<?php
declare(strict_types=1);

function handover_can_reschedule(array $handover): bool
{
    return in_array($handover['status'], ['requested', 'awaiting_receipt', 'receipt_review', 'delivered'], true)
        && handover_is_source_issuer($handover);
}

function handover_can_top_up(array $handover): bool
{
    return in_array($handover['status'], ['awaiting_receipt', 'delivered'], true)
        && !handover_is_storage_transfer($handover)
        && !handover_is_staff_custody($handover)
        && Auth::hasPermission('handovers.create')
        && (Auth::isOwner() || handover_user_is_source_owner($handover, (int) Auth::id()));
}

function handover_line_revision(array $lines): string
{
    $quantities = [];
    foreach ($lines as $line) {
        $quantities[(int) $line['id']] = [
            (int) $line['item_id'], (float) $line['quantity_handed'], (float) $line['quantity_received'],
            (float) $line['quantity_used'], (float) $line['quantity_returned'],
        ];
    }
    ksort($quantities);
    return hash('sha256', json_encode($quantities, JSON_THROW_ON_ERROR));
}

function handover_lock_snapshot(array $handover, ?array $lines = null): array
{
    $current = Database::fetch('SELECT * FROM handovers WHERE id = :id FOR UPDATE', ['id' => (int) $handover['id']]);
    if ($current === null || $current['status'] !== $handover['status']) {
        throw new DomainException('The handover changed. Reload it before continuing.');
    }
    if ($lines !== null) {
        $currentLines = Database::fetchAll('SELECT * FROM handover_lines WHERE handover_id = :id FOR UPDATE', ['id' => (int) $handover['id']]);
        if (handover_line_revision($lines) !== handover_line_revision($currentLines)) {
            throw new DomainException('The handover quantities changed. Reload it and review the lines.');
        }
    }
    return $current;
}

function handle_handovers_reschedule_submit(array $params): void
{
    app_ready_or_redirect();
    Auth::requirePermission('handovers.view');
    verify_csrf();
    $handover = find_handover_or_abort((int) $params['id']);
    if (!handover_can_reschedule($handover)) {
        abort(403, 'Only the issuer can reschedule an open handover.');
    }
    $id = (int) $handover['id'];
    $date = normalize_workflow_date((string) input('scheduled_for_date'));
    if ($date < '2000-01-01' || $date > '2099-12-31') {
        flash('danger', 'Choose a valid handover date.');
        redirect('/handovers/' . $id);
    }
    $pdo = Database::connection();
    $pdo->beginTransaction();
    try {
        $current = handover_lock_snapshot($handover);
        $changed = $current['scheduled_for_date'] !== $date;
        if ($changed) {
            Database::execute('UPDATE handovers SET scheduled_for_date = :date, updated_by = :user, updated_at = NOW() WHERE id = :id', [
                'date' => $date, 'user' => (int) Auth::id(), 'id' => $id,
            ]);
            record_activity('handover.rescheduled', 'handover', $id, 'Rescheduled ' . $handover['handover_number'], ['from' => $current['scheduled_for_date'], 'to' => $date]);
        }
        $pdo->commit();
        flash('success', 'Handover rescheduled.');
    } catch (Throwable $exception) {
        $pdo->rollBack();
        flash('danger', $exception instanceof DomainException ? $exception->getMessage() : 'Could not reschedule the handover.');
        redirect('/handovers/' . $id);
    }
    if ($changed) {
        notify_handover_open_change($handover, 'handover_rescheduled', 'The scheduled date is now ' . $date . '.');
    }
    redirect('/handovers/' . $id);
}

function handle_handovers_top_up_submit(array $params): void
{
    app_ready_or_redirect();
    Auth::requirePermission('handovers.view');
    verify_csrf();
    $handover = find_handover_or_abort((int) $params['id']);
    if (!handover_can_top_up($handover)) {
        abort(403, 'Only the issuing storage owner can add items while the handover is awaiting receipt or delivered.');
    }
    $id = (int) $handover['id'];
    $lines = handover_lines($id);
    $itemId = normalize_entity_id(input('item_id'));
    $rawQuantity = input('quantity');
    $quantity = is_numeric_value($rawQuantity) ? round(quantity_value($rawQuantity), 2) : 0;
    if ($itemId === null || $quantity <= 0 || $quantity >= 10000000000 || !hash_equals(handover_line_revision($lines), (string) input('line_revision'))) {
        flash('danger', 'Reload the handover and choose an item and valid quantity.');
        redirect('/handovers/' . $id);
    }
    $pdo = Database::connection();
    $pdo->beginTransaction();
    $awaitingReceipt = $handover['status'] === 'awaiting_receipt';
    try {
        handover_lock_snapshot($handover, $lines);
        $item = Database::fetch('SELECT * FROM items WHERE id = :id AND is_active = 1', ['id' => $itemId]);
        if ($item === null || !storage_exists_for_assignment((int) $handover['source_storage_id'])) {
            throw new DomainException('Choose an active item from the handover source storage.');
        }
        $balance = item_storage_balance_record($itemId, (int) $handover['source_storage_id']);
        if ($balance === null || (float) $balance['quantity'] < $quantity) {
            throw new DomainException('The source storage does not have enough stock for this top-up.');
        }
        issue_handover_inventory($handover, [['item_id' => $itemId, 'item_name' => $item['name'], 'quantity_handed' => $quantity]], (int) Auth::id());
        // A fresh line ID makes stale browser and mobile closeouts ask for the top-up's return quantity.
        Database::execute('INSERT INTO handover_lines
            (handover_id, item_id, item_name, item_sku, unit, quantity_handed, quantity_received, quantity_used, quantity_returned, created_at, updated_at)
            VALUES (:handover, :item, :name, :sku, :unit, :handed, :received, 0, 0, NOW(), NOW())', [
            'handover' => $id, 'item' => $itemId, 'name' => $item['name'], 'sku' => $item['sku'],
            'unit' => $item['unit'], 'handed' => $quantity, 'received' => $awaitingReceipt ? 0 : $quantity,
        ]);
        $lineId = Database::lastInsertId();
        Database::execute('UPDATE handovers SET updated_by = :user, updated_at = NOW() WHERE id = :id', ['user' => (int) Auth::id(), 'id' => $id]);
        record_activity('handover.topped_up', 'handover', $id, 'Added stock to ' . $handover['handover_number'], [
            'line_id' => $lineId, 'item_id' => $itemId, 'quantity' => $quantity, 'awaiting_receipt' => $awaitingReceipt,
        ]);
        $pdo->commit();
        flash('success', $awaitingReceipt
            ? 'Items added. The receiver can confirm them on this handover.'
            : 'Extra stock added to this handover. The receiver can report it in the same closeout.');
    } catch (Throwable $exception) {
        $pdo->rollBack();
        flash('danger', $exception instanceof DomainException ? $exception->getMessage() : 'Could not add stock. Refresh and check the current source balance.');
        redirect('/handovers/' . $id);
    }
    notify_handover_open_change($handover, 'handover_topped_up', 'Added ' . format_quantity($quantity) . ' ' . $item['unit'] . ' of ' . $item['name']
        . ($awaitingReceipt ? '. Confirm the new line with the rest of your receipt.' : '. Include the new line in the same usage report.'));
    redirect('/handovers/' . $id);
}

function notify_handover_open_change(array $handover, string $event, string $message): void
{
    $recipientId = (int) ($handover['recipient_user_id'] ?? 0);
    notify_workflow_participants_and_observers((int) Auth::id(), [
        $recipientId, (int) $handover['created_by'], (int) ($handover['approver_user_id'] ?? 0),
    ], [(int) $handover['source_storage_id'], (int) ($handover['destination_storage_id'] ?? 0)],
        $event, 'Handover ' . $handover['handover_number'] . ' updated', $message,
        url('/handovers/' . $handover['id']), 'handover', (int) $handover['id'], [$recipientId]);
}
