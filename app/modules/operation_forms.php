<?php
declare(strict_types=1);

function operation_form_visibility(): array
{
    if (Auth::hasPermission('forms.view_all')) {
        return ['1 = 1', []];
    }
    return ['(form.created_by = :creator OR form.recipient_user_id = :recipient)', [
        'creator' => (int) Auth::id(), 'recipient' => (int) Auth::id(),
    ]];
}

function operation_form_find(int $id): array
{
    app_ready_or_redirect();
    Auth::requirePermission('forms.view');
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
    return Auth::isOwner() || (int) $form['created_by'] === (int) Auth::id()
        || (int) ($form['recipient_user_id'] ?? 0) === (int) Auth::id();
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
    Auth::requirePermission('forms.view');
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
                (SELECT COUNT(*) FROM operation_form_documents document WHERE document.form_id = form.id AND document.document_type = "signed") AS signed_count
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
         WHERE user.is_active = 1 AND (user.role = "owner" OR EXISTS (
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
    if ($recipientId !== null && (!Database::scalar('SELECT id FROM users WHERE id = :id AND is_active = 1', ['id' => $recipientId]) || !Auth::userHasPermission($recipientId, 'forms.view'))) {
        $errors[] = 'The selected recipient needs an active account with Forms access.';
    }
    if ($errors !== []) {
        flash_old_input($values + ['recipient_user_id' => $recipientId]);
        flash_errors($errors);
        redirect('/forms/create');
    }
    $pdo = Database::connection();
    $filename = 'form-' . bin2hex(random_bytes(16)) . '.docx';
    ensure_directory_exists(workflow_upload_directory());
    $path = workflow_document_path($filename);
    try {
        $pdo->beginTransaction();
        Database::execute(
            'INSERT INTO operation_forms (order_number, submission_token, operating_date, coordinator_name, identity_number, time_from, time_to, daily_rate, recipient_user_id, created_by, created_at)
             VALUES (:order_number, :token, :operating_date, :coordinator_name, :identity_number, :time_from, :time_to, :daily_rate, :recipient, :creator, NOW())',
            array_map(static fn (string $value): ?string => $value === '' ? null : $value, $values) + [
                'order_number' => 'PENDING-' . substr($token, 0, 48), 'token' => $token,
                'recipient' => $recipientId, 'creator' => (int) Auth::id(),
            ]
        );
        $id = Database::lastInsertId();
        $order = 'DJ-' . str_replace('-', '', $values['operating_date']) . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        Database::execute('UPDATE operation_forms SET order_number = :number WHERE id = :id', ['number' => $order, 'id' => $id]);
        generate_operation_form_docx($values + ['order_number' => $order], $path);
        operation_form_store_document($id, 'original', $filename, $order . '.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        record_activity('operation_form.issued', 'operation_form', $id, 'Issued operating form ' . $order, ['operating_date' => $values['operating_date'], 'recipient_user_id' => $recipientId]);
        if ($recipientId !== null && $recipientId !== (int) Auth::id()) {
            create_notification($recipientId, 'operation_form.issued', 'Operating form ' . $order, 'Print the form and upload the signed copy after completion.', '/forms/' . $id, 'operation_form', $id, (int) Auth::id());
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        @unlink($path);
        $duplicate = Database::fetch('SELECT id FROM operation_forms WHERE submission_token = :token AND created_by = :creator', ['token' => $token, 'creator' => (int) Auth::id()]);
        if ($duplicate !== null) {
            redirect('/forms/' . $duplicate['id'] . '?download=1');
        }
        error_log('Operating form issuance failed: ' . $exception->getMessage());
        flash('danger', 'The form could not be saved. No order was issued. Please try again.');
        flash_old_input($values + ['recipient_user_id' => $recipientId]);
        redirect('/forms/create');
    }
    flash('success', 'Operating form issued. The order number and date are now locked.');
    redirect('/forms/' . $id . '?download=1');
}

function handle_operation_forms_show(array $params): void
{
    $form = operation_form_find((int) $params['id']);
    $documents = Database::fetchAll(
        'SELECT document.*, uploader.name AS uploader_name FROM operation_form_documents document
         JOIN users uploader ON uploader.id = document.uploaded_by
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
