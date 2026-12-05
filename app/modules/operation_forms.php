<?php
declare(strict_types=1);

function operation_form_visibility(): array
{
    if (Auth::hasPermission('forms.view') && Auth::hasPermission('forms.view_all')) {
        return ['1 = 1', []];
    }
    return ['(form.created_by = :creator OR form.recipient_user_id = :recipient)', [
        'creator' => (int) Auth::id(), 'recipient' => (int) Auth::id(),
    ]];
}

function operation_forms_can_access(): bool
{
    return Auth::hasPermission('forms.view') || ((Auth::user()['role'] ?? '') === 'admin' && (bool) Database::scalar(
        'SELECT 1 FROM operation_forms WHERE recipient_user_id = :id LIMIT 1',
        ['id' => (int) Auth::id()]
    ));
}

function operation_forms_require_access(): void
{
    Auth::requireLogin();
    if (!operation_forms_can_access()) {
        abort(403, 'You do not have access to operating forms.');
    }
}

function operation_form_recipient_is_eligible(int $id): bool
{
    $recipient = Database::fetch('SELECT role FROM users WHERE id = :id AND is_active = 1', ['id' => $id]);
    return $recipient !== null && (in_array($recipient['role'], ['admin', 'owner'], true) || Auth::userHasPermission($id, 'forms.view'));
}

function operation_form_find(int $id): array
{
    app_ready_or_redirect();
    operation_forms_require_access();
    [$where, $params] = operation_form_visibility();
    $form = Database::fetch(
        'SELECT form.*, issuer.name AS issuer_name, recipient.name AS recipient_name
         FROM operation_forms form
         JOIN users issuer ON issuer.id = form.created_by
         LEFT JOIN users recipient ON recipient.id = form.recipient_user_id
         WHERE form.id = :id AND ' . $where,
        ['id' => $id] + $params
    );
    if ($form === null) {
        abort(404, 'Operating form not found.');
    }
    return $form;
}

function operation_form_can_upload(array $form): bool
{
    return empty($form['superseded_by']) && (Auth::isOwner() || (int) $form['created_by'] === (int) Auth::id()
        || (int) ($form['recipient_user_id'] ?? 0) === (int) Auth::id());
}

function operation_form_can_manage(array $form): bool
{
    return empty($form['superseded_by']) && (Auth::isOwner() || (int) $form['created_by'] === (int) Auth::id());
}

function operation_form_input_errors(array $values): array
{
    $errors = [];
    $date = (string) ($values['operating_date'] ?? '');
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if ($parsed === false || $parsed->format('Y-m-d') !== $date || $date < '2000-01-01' || $date > '2099-12-31') {
        $errors[] = 'Choose a valid operating date.';
    }
    foreach (['coordinator_name' => 80, 'identity_number' => 40] as $key => $maximum) {
        $value = (string) ($values[$key] ?? '');
        if (mb_strlen($value) > $maximum || preg_match('/[\x00-\x1F\x7F]/u', $value)) {
            $errors[] = $key === 'coordinator_name' ? 'Coordinator name must be one line, up to 80 characters.' : 'ID / Iqama must be one line, up to 40 characters.';
        }
    }
    foreach (['time_from', 'time_to'] as $key) {
        $time = (string) ($values[$key] ?? '');
        if ($time !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time)) {
            $errors[] = 'Choose a valid operating time.';
        }
    }
    $rate = (string) ($values['daily_rate'] ?? '');
    if ($rate !== '' && !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $rate)) {
        $errors[] = 'Daily rate must be a non-negative amount with at most two decimal places.';
    }
    return $errors;
}

function handle_operation_forms_index(): void
{
    app_ready_or_redirect();
    operation_forms_require_access();
    [$where, $params] = operation_form_visibility();
    $search = mb_substr(trim((string) query('search')), 0, 100);
    if ($search !== '') {
        $where .= ' AND (form.order_number LIKE :order_search OR form.coordinator_name LIKE :name_search)';
        $params += ['order_search' => '%' . $search . '%', 'name_search' => '%' . $search . '%'];
    }
    $page = max(1, (int) query('page', 1));
    $total = (int) Database::scalar('SELECT COUNT(*) FROM operation_forms form WHERE ' . $where, $params);
    $page = min($page, max(1, (int) ceil($total / 50)));
    $forms = Database::fetchAll(
        'SELECT form.*, issuer.name AS issuer_name, recipient.name AS recipient_name,
                (SELECT COUNT(*) FROM operation_form_documents document WHERE document.form_id = form.id AND document.document_type = "signed") AS signed_count,
                (SELECT document.confirmed_at FROM operation_form_documents document WHERE document.form_id = form.id AND document.document_type = "signed" ORDER BY document.id DESC LIMIT 1) AS signed_confirmed_at
         FROM operation_forms form
         JOIN users issuer ON issuer.id = form.created_by
         LEFT JOIN users recipient ON recipient.id = form.recipient_user_id
         WHERE ' . $where . ' ORDER BY form.created_at DESC, form.id DESC LIMIT 50 OFFSET ' . (($page - 1) * 50),
        $params
    );
    View::render('forms/index', compact('forms', 'search', 'page', 'total') + ['title' => 'Forms']);
}

function handle_operation_forms_create_page(): void
{
    app_ready_or_redirect();
    Auth::requirePermission('forms.view');
    Auth::requirePermission('forms.create');
    $recipients = Database::fetchAll(
        'SELECT user.id, user.name, user.email FROM users user
         WHERE user.is_active = 1 AND (user.role IN ("owner", "admin") OR EXISTS (
             SELECT 1 FROM user_permissions permission
             WHERE permission.user_id = user.id AND permission.permission_key = "forms.view"
         )) ORDER BY user.name'
    );
    View::render('forms/form', ['title' => 'Issue DJ Operating Form', 'recipients' => $recipients, 'submissionToken' => bin2hex(random_bytes(32))]);
}

function handle_operation_forms_create(): void
{
    app_ready_or_redirect();
    Auth::requirePermission('forms.view');
    Auth::requirePermission('forms.create');
    verify_csrf();
    $token = (string) input('submission_token');
    if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
        abort(422, 'Invalid form submission. Reload the form and try again.');
    }
    $existing = Database::fetch('SELECT id, created_by FROM operation_forms WHERE submission_token = :token', ['token' => $token]);
    if ($existing !== null) {
        if ((int) $existing['created_by'] !== (int) Auth::id()) {
            abort(403, 'Invalid form submission.');
        }
        redirect('/forms/' . $existing['id'] . '?download=1');
    }
    $values = [];
    foreach (['operating_date', 'coordinator_name', 'identity_number', 'time_from', 'time_to', 'daily_rate'] as $key) {
        $values[$key] = trim((string) input($key));
    }
    $errors = operation_form_input_errors($values);
    $recipientId = normalize_entity_id(input('recipient_user_id'));
    if ($recipientId !== null && !operation_form_recipient_is_eligible($recipientId)) {
        $errors[] = 'Choose an active admin or an employee with Forms access.';
    }
    if ($errors !== []) {
        flash_old_input($values + ['recipient_user_id' => $recipientId]);
        flash_errors($errors);
        redirect('/forms/create');
    }
    try {
        $id = operation_form_issue($values, $recipientId, $token);
    } catch (Throwable $exception) {
        $duplicate = Database::fetch('SELECT id FROM operation_forms WHERE submission_token = :token AND created_by = :creator', ['token' => $token, 'creator' => (int) Auth::id()]);
        if ($duplicate !== null) {
            redirect('/forms/' . $duplicate['id'] . '?download=1');
        }
        error_log('Operating form issuance failed: ' . $exception->getMessage());
        flash('danger', 'The form could not be saved. No order was issued. Please try again.');
        flash_old_input($values + ['recipient_user_id' => $recipientId]);
        redirect('/forms/create');
    }
    flash('success', 'Operating form issued.');
    redirect('/forms/' . $id . '?download=1');
}

function operation_form_issue(array $values, ?int $recipientId, string $token, ?int $replaces = null): int
{
    $pdo = Database::connection();
    $filename = 'form-' . bin2hex(random_bytes(16)) . '.docx';
    ensure_directory_exists(workflow_upload_directory());
    $path = workflow_document_path($filename);
    try {
        $pdo->beginTransaction();
        $issuerId = (int) Auth::id();
        if ($replaces !== null) {
            $previous = operation_form_lock_active($replaces);
            if (operation_form_latest_signed($replaces) !== null || $previous['operating_date'] === $values['operating_date']) {
                throw new DomainException('Choose a different date. A returned form cannot be rescheduled.');
            }
            $issuerId = (int) $previous['created_by'];
        }
        Database::execute(
            'INSERT INTO operation_forms (order_number, submission_token, operating_date, coordinator_name, identity_number, time_from, time_to, daily_rate, recipient_user_id, created_by, created_at)
             VALUES (:order_number, :token, :operating_date, :coordinator_name, :identity_number, :time_from, :time_to, :daily_rate, :recipient, :creator, NOW())',
            array_map(static fn (string $value): ?string => $value === '' ? null : $value, $values) + [
                'order_number' => 'PENDING-' . substr($token, 0, 48), 'token' => $token,
                'recipient' => $recipientId, 'creator' => $issuerId,
            ]
        );
        $id = Database::lastInsertId();
        $order = 'DJ-' . str_replace('-', '', $values['operating_date']) . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        Database::execute('UPDATE operation_forms SET order_number = :number WHERE id = :id', ['number' => $order, 'id' => $id]);
        generate_operation_form_docx($values + ['order_number' => $order], $path);
        operation_form_store_document($id, 'original', $filename, $order . '.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        record_activity('operation_form.issued', 'operation_form', $id, 'Issued operating form ' . $order, ['operating_date' => $values['operating_date'], 'recipient_user_id' => $recipientId]);
        if ($replaces !== null) {
            Database::execute('UPDATE operation_forms SET superseded_by = :replacement WHERE id = :id', ['replacement' => $id, 'id' => $replaces]);
            record_activity('operation_form.rescheduled', 'operation_form', $replaces, 'Rescheduled as ' . $order, ['replacement_id' => $id, 'operating_date' => $values['operating_date']]);
        }
        if ($recipientId !== null && $recipientId !== (int) Auth::id()) {
            create_notification($recipientId, 'operation_form.issued', 'Operating form ' . $order, 'Print the form and upload the signed copy after completion.', '/forms/' . $id, 'operation_form', $id, (int) Auth::id());
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        @unlink($path);
        throw $exception;
    }
    return $id;
}

function operation_form_lock_active(int $id): array
{
    $form = Database::fetch('SELECT * FROM operation_forms WHERE id = :id FOR UPDATE', ['id' => $id]);
    if ($form === null || !empty($form['superseded_by'])) {
        throw new DomainException('This form has been replaced. Open the current order.');
    }
    return $form;
}

function operation_form_latest_signed(int $id): ?array
{
    return Database::fetch('SELECT * FROM operation_form_documents WHERE form_id = :id AND document_type = "signed" ORDER BY id DESC LIMIT 1', ['id' => $id]);
}

function handle_operation_forms_reschedule(array $params): void
{
    $form = operation_form_find((int) $params['id']);
    if (!operation_form_can_manage($form)) {
        abort(403, 'Only the issuer or Owner can reschedule an active form.');
    }
    verify_csrf();
    $values = [];
    foreach (['coordinator_name', 'identity_number', 'time_from', 'time_to', 'daily_rate'] as $key) {
        $values[$key] = (string) ($form[$key] ?? '');
    }
    $values['time_from'] = substr($values['time_from'], 0, 5);
    $values['time_to'] = substr($values['time_to'], 0, 5);
    $values['operating_date'] = trim((string) input('operating_date'));
    $errors = operation_form_input_errors($values);
    try {
        if ($errors !== []) {
            throw new DomainException($errors[0]);
        }
        $recipientId = normalize_entity_id($form['recipient_user_id']);
        if ($recipientId !== null && !operation_form_recipient_is_eligible($recipientId)) {
            throw new DomainException('The assigned recipient is no longer eligible. Issue a new form with an active recipient.');
        }
        $replacement = operation_form_issue($values, $recipientId, bin2hex(random_bytes(32)), (int) $form['id']);
    } catch (Throwable $exception) {
        flash('danger', $exception instanceof DomainException ? $exception->getMessage() : 'Could not reschedule the form.');
        redirect('/forms/' . $form['id']);
    }
    flash('success', 'Rescheduled. Use the replacement order for signing.');
    redirect('/forms/' . $replacement);
}

function handle_operation_forms_show(array $params): void
{
    $form = operation_form_find((int) $params['id']);
    $documents = Database::fetchAll(
        'SELECT document.*, uploader.name AS uploader_name, confirmer.name AS confirmer_name FROM operation_form_documents document
         JOIN users uploader ON uploader.id = document.uploaded_by
         LEFT JOIN users confirmer ON confirmer.id = document.confirmed_by
         WHERE document.form_id = :id AND document.document_type = "signed" ORDER BY document.created_at DESC, document.id DESC',
        ['id' => (int) $form['id']]
    );
    View::render('forms/show', ['title' => $form['order_number'], 'form' => $form, 'documents' => $documents]);
}

function handle_operation_forms_download(array $params): void
{
    $form = operation_form_find((int) $params['id']);
    $document = Database::fetch('SELECT * FROM operation_form_documents WHERE form_id = :id AND document_type = "original" ORDER BY id LIMIT 1', ['id' => $form['id']]);
    if ($document === null) {
        abort(404, 'The original form document is missing. Contact the owner.');
    }
    operation_form_send_document($document);
}

function handle_operation_forms_pdf(array $params): void
{
    $form = operation_form_find((int) $params['id']);
    if (!empty($form['superseded_by'])) {
        abort(410, 'This order was replaced. Download the replacement for signing.');
    }
    $pdf = operation_form_pdf_payload($form);
    if (query('inline') === '1') {
        send_inline_file_headers('application/pdf', $form['order_number'] . '.pdf', strlen($pdf));
    } else {
        send_download_headers('application/pdf', $form['order_number'] . '.pdf', strlen($pdf));
    }
    echo $pdf;
}

function handle_operation_forms_signed_upload(array $params): void
{
    $form = operation_form_find((int) $params['id']);
    if (!operation_form_can_upload($form)) {
        abort(403, 'Only the issuer, assigned recipient, or owner can return a signed copy.');
    }
    verify_csrf();
    $file = uploaded_file('signed_copy');
    $error = $file === null ? 'Choose a signed PDF or image.' : validate_purchase_document_upload($file);
    if ($error !== null) {
        flash('danger', str_replace(['Purchase documents', 'purchase document', 'purchase image'], ['Signed copies', 'signed copy', 'signed image'], $error));
        redirect('/forms/' . $form['id']);
    }
    $meta = purchase_document_file_meta($file);
    ensure_directory_exists(workflow_upload_directory());
    $filename = 'form-signed-' . bin2hex(random_bytes(16)) . '.' . $meta['extension'];
    $path = workflow_document_path($filename);
    if (!move_uploaded_file($file['tmp_name'], $path)) {
        flash('danger', 'Could not save the signed copy. Please try again.');
        redirect('/forms/' . $form['id']);
    }
    $pdo = Database::connection();
    try {
        $pdo->beginTransaction();
        operation_form_lock_active((int) $form['id']);
        operation_form_store_document((int) $form['id'], 'signed', $filename, $form['order_number'] . '-signed.' . $meta['extension'], $meta['mime_type']);
        record_activity('operation_form.signed', 'operation_form', (int) $form['id'], 'Signed copy returned for ' . $form['order_number']);
        if ((int) $form['created_by'] !== (int) Auth::id()) {
            create_notification((int) $form['created_by'], 'operation_form.signed', 'Signed form returned: ' . $form['order_number'], Auth::user()['name'] . ' uploaded a signed copy.', '/forms/' . $form['id'], 'operation_form', (int) $form['id'], (int) Auth::id());
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        @unlink($path);
        error_log('Signed operating form upload failed: ' . $exception->getMessage());
        flash('danger', 'The signed copy could not be saved. Please try again.');
        redirect('/forms/' . $form['id']);
    }
    flash('success', 'Signed copy saved. Previous copies and the issued form remain unchanged.');
    redirect('/forms/' . $form['id']);
}

function handle_operation_forms_confirm_signed(array $params): void
{
    $form = operation_form_find((int) $params['id']);
    if (!operation_form_can_manage($form)) {
        abort(403, 'Only the issuer or Owner can confirm a signed copy.');
    }
    verify_csrf();
    $pdo = Database::connection();
    $pdo->beginTransaction();
    try {
        operation_form_lock_active((int) $form['id']);
        $document = operation_form_latest_signed((int) $form['id']);
        if ($document === null || (int) $document['id'] !== (int) $params['document_id']) {
            throw new DomainException('Open and review the latest uploaded signed copy first.');
        }
        $path = workflow_document_path($document['stored_filename']);
        if (!is_file($path) || filesize($path) !== (int) $document['file_size']) {
            throw new DomainException('The signed copy is missing or incomplete. Upload it again before confirming.');
        }
        if ($document['confirmed_at'] === null) {
            Database::execute('UPDATE operation_form_documents SET confirmed_at = NOW(), confirmed_by = :user WHERE id = :id', [
                'user' => (int) Auth::id(), 'id' => (int) $document['id'],
            ]);
            record_activity('operation_form.confirmed', 'operation_form', (int) $form['id'], 'Confirmed the signed copy of ' . $form['order_number'], ['document_id' => (int) $document['id']]);
        }
        $pdo->commit();
        flash('success', 'Signed copy confirmed.');
    } catch (Throwable $exception) {
        $pdo->rollBack();
        flash('danger', $exception instanceof DomainException ? $exception->getMessage() : 'Could not confirm the signed copy.');
    }
    redirect('/forms/' . $form['id']);
}

function handle_operation_forms_document(array $params): void
{
    $form = operation_form_find((int) $params['id']);
    $document = Database::fetch('SELECT * FROM operation_form_documents WHERE id = :document AND form_id = :form AND document_type = "signed"', [
        'document' => (int) $params['document_id'], 'form' => (int) $form['id'],
    ]);
    if ($document === null) {
        abort(404, 'Signed copy not found.');
    }
    operation_form_send_document($document, query('download') !== '1');
}
