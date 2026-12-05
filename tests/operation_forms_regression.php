<?php
declare(strict_types=1);

$options = getopt('', ['base-url:']);
$baseUrl = rtrim((string) ($options['base-url'] ?? ''), '/');
if (!in_array(strtolower((string) parse_url($baseUrl, PHP_URL_HOST)), ['127.0.0.1', 'localhost', '::1'], true)) {
    fwrite(STDERR, "Usage: php tests/operation_forms_regression.php --base-url=http://127.0.0.1:8080\nThis test runs only against an isolated local database/server.\n");
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/modules.php';
require dirname(__DIR__) . '/scripts/backup_helpers.php';

function forms_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function forms_request(string $cookie, string $method, string $path, ?array $data = null): array
{
    global $baseUrl;
    $curl = curl_init($baseUrl . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 30]);
    if ($method === 'POST') {
        curl_setopt($curl, CURLOPT_POST, true);
        $multipart = count(array_filter($data ?? [], static fn ($value): bool => $value instanceof CURLFile)) > 0;
        curl_setopt($curl, CURLOPT_POSTFIELDS, $multipart ? $data : http_build_query($data ?? []));
    }
    $response = curl_exec($curl);
    forms_assert($response !== false, 'HTTP request failed: ' . curl_error($curl));
    $size = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    return ['status' => (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'headers' => substr($response, 0, $size), 'body' => substr($response, $size)];
}

function forms_field(string $html, string $name): string
{
    $document = new DOMDocument();
    @$document->loadHTML($html);
    $node = (new DOMXPath($document))->query('//input[@name="' . $name . '"]')->item(0);
    forms_assert($node instanceof DOMElement, 'Missing input: ' . $name);
    return $node->getAttribute('value');
}

$prefix = 'ZZFORMS' . strtoupper(bin2hex(random_bytes(5)));
$password = bin2hex(random_bytes(16));
$users = [];
$cookies = [];
$temporaryFiles = [];
$stockBefore = Database::fetchAll('SELECT * FROM item_storage_balances ORDER BY id');
$movementsBefore = (int) Database::scalar('SELECT COUNT(*) FROM inventory_movements');

try {
    foreach (['issuer' => 'owner', 'recipient' => 'admin', 'outsider' => 'staff'] as $name => $role) {
        $email = strtolower($prefix . '-' . $name) . '@example.test';
        Database::execute('INSERT INTO users (name, email, password_hash, role, is_active, created_at, updated_at) VALUES (:name, :email, :hash, :role, 1, NOW(), NOW())', [
            'name' => $prefix . ' ' . $name, 'email' => $email, 'hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role,
        ]);
        $users[$name] = Database::lastInsertId();
        if ($name === 'outsider') {
            save_user_permissions($users[$name], ['forms.view']);
        }
        $cookies[$name] = tempnam(sys_get_temp_dir(), 'forms-cookie-');
        $login = forms_request($cookies[$name], 'GET', '/login');
        $response = forms_request($cookies[$name], 'POST', '/login', ['_token' => forms_field($login['body'], '_token'), 'email' => $email, 'password' => $password]);
        forms_assert($response['status'] === 302, 'Test account login failed.');
    }
    $cookies['anonymous'] = tempnam(sys_get_temp_dir(), 'forms-cookie-');
    forms_assert(forms_request($cookies['anonymous'], 'GET', '/forms')['status'] === 302, 'Anonymous forms access must require login.');
    $create = forms_request($cookies['issuer'], 'GET', '/forms/create');
    forms_assert($create['status'] === 200, 'Create form did not load.');
    forms_assert(str_contains($create['body'], $prefix . ' recipient'), 'Active admin must be selectable without a general Forms grant.');
    forms_assert(forms_field($create['body'], 'operating_date') === date('Y-m-d'), 'Operating date must default to today.');
    $data = ['_token' => forms_field($create['body'], '_token'), 'submission_token' => forms_field($create['body'], 'submission_token'),
        'operating_date' => '2026-12-15', 'coordinator_name' => $prefix . ' <script>alert(1)</script>',
        'identity_number' => '1234567890', 'time_from' => '23:00', 'time_to' => '02:00', 'daily_rate' => '500.50',
        'recipient_user_id' => $users['recipient'], 'order_number' => 'FORGED-ORDER'];
    forms_assert(forms_request($cookies['issuer'], 'POST', '/forms/create', array_replace($data, ['_token' => 'invalid']))['status'] === 419, 'Issuance must reject invalid CSRF.');
    $created = forms_request($cookies['issuer'], 'POST', '/forms/create', $data);
    forms_assert($created['status'] === 302 && str_contains($created['headers'], '?download=1'), 'Save must open the saved form and download.');
    $form = Database::fetch('SELECT * FROM operation_forms WHERE submission_token = :token', ['token' => $data['submission_token']]);
    forms_assert($form !== null && str_starts_with($form['order_number'], 'DJ-20261215-'), 'System-generated order number was not stored.');
    $id = (int) $form['id'];
    $show = forms_request($cookies['issuer'], 'GET', '/forms/' . $id);
    forms_assert($show['status'] === 200 && str_contains($show['body'], 'readonly class="operation-form-locked"'), 'Saved order/date must be read-only.');
    forms_assert(str_contains($show['body'], '/pdf?inline=1'), 'Print preview must open the actual signing PDF.');
    forms_assert(!str_contains($show['body'], '<script>alert(1)</script>'), 'Coordinator values must be escaped in HTML.');
    forms_assert(forms_request($cookies['recipient'], 'GET', '/forms/' . $id)['status'] === 200, 'Assigned recipient must see the form.');
    forms_assert(forms_request($cookies['outsider'], 'GET', '/forms/' . $id)['status'] === 404, 'Unrelated staff must not see the form.');
    forms_assert(!str_contains(forms_request($cookies['outsider'], 'GET', '/forms')['body'], $form['order_number']), 'Unrelated forms must not appear in the list.');
    forms_assert(str_contains(forms_request($cookies['issuer'], 'GET', '/forms?search=' . urlencode($prefix))['body'], $form['order_number']), 'Search must find the issued form.');
    forms_request($cookies['issuer'], 'POST', '/forms/create', array_replace($data, ['operating_date' => '2026-12-16']));
    forms_assert((int) Database::scalar('SELECT COUNT(*) FROM operation_forms WHERE created_by = :id', ['id' => $users['issuer']]) === 1, 'Retry must not issue a duplicate order.');
    forms_assert(Database::scalar('SELECT operating_date FROM operation_forms WHERE id = :id', ['id' => $id]) === '2026-12-15', 'Retry must not change the original date.');
    forms_assert(forms_request($cookies['issuer'], 'POST', '/forms/' . $id, ['_token' => $data['_token'], 'operating_date' => '2027-01-01'])['status'] === 404, 'Issued form must not have an update route.');
    $download = forms_request($cookies['recipient'], 'GET', '/forms/' . $id . '/download');
    forms_assert($download['status'] === 200 && str_starts_with($download['body'], 'PK') && str_contains(strtolower($download['headers']), 'attachment;'), 'Original Word download must work.');
    $originalHash = hash('sha256', $download['body']);
    $pdf = forms_request($cookies['recipient'], 'GET', '/forms/' . $id . '/pdf');
    forms_assert($pdf['status'] === 200 && str_starts_with($pdf['body'], '%PDF-') && str_contains($pdf['headers'], 'application/pdf'), 'Assigned admin must be able to download a real signing PDF.');
    [$logoWidth, $logoHeight] = getimagesize(kona_official_logo_path());
    $fontPath = base_path('storage/files/operation-form-fonts');
    $expectedFont = is_file($fontPath . '/Arial.TTF') && is_file($fontPath . '/Arialbd.TTF') ? 'ArialMT' : 'DejaVuSans';
    forms_assert(preg_match_all('~/Type\s*/Page\b~', $pdf['body']) === 3
        && str_contains($pdf['body'], $expectedFont)
        && preg_match('~/Width\s+' . $logoWidth . '\s+/Height\s+' . $logoHeight . '\b~', $pdf['body']) === 1, 'Signing PDF must have three pages and embed the expected font and official logo.');
    $preview = forms_request($cookies['recipient'], 'GET', '/forms/' . $id . '/pdf?inline=1');
    forms_assert($preview['status'] === 200 && str_starts_with($preview['body'], '%PDF-')
        && str_contains(strtolower($preview['headers']), 'content-disposition: inline'), 'Print preview must serve the signing PDF inline.');
    forms_assert(forms_request($cookies['outsider'], 'GET', '/forms/' . $id . '/pdf?inline=1')['status'] === 404, 'Unrelated users must not preview the PDF.');
    forms_assert(forms_request($cookies['outsider'], 'GET', '/forms/' . $id . '/pdf')['status'] === 404, 'Unrelated users must not download the PDF.');
    forms_assert(forms_request($cookies['anonymous'], 'GET', '/forms/' . $id . '/pdf')['status'] === 302, 'Signing PDF must require login.');
    forms_assert(forms_request($cookies['outsider'], 'GET', '/forms/' . $id . '/download')['status'] === 404, 'Unrelated users must not download the form.');
    forms_assert((int) Database::scalar('SELECT COUNT(*) FROM notifications WHERE entity_type = "operation_form" AND entity_id = :id AND user_id = :recipient', ['id' => $id, 'recipient' => $users['recipient']]) === 1, 'Recipient must receive an issuance notification once.');

    $recipientPage = forms_request($cookies['recipient'], 'GET', '/forms/' . $id);
    $recipientToken = forms_field($recipientPage['body'], '_token');
    forms_assert(forms_request($cookies['recipient'], 'POST', '/forms/' . $id . '/reschedule', ['_token' => $recipientToken, 'operating_date' => '2026-12-17'])['status'] === 403, 'Assignee must not change the operating date.');
    $badFile = tempnam(sys_get_temp_dir(), 'forms-invalid-');
    $temporaryFiles[] = $badFile;
    file_put_contents($badFile, '<?php echo "not an image";');
    forms_request($cookies['recipient'], 'POST', '/forms/' . $id . '/signed', ['_token' => $recipientToken, 'signed_copy' => new CURLFile($badFile, 'image/png', 'signed.png')]);
    forms_assert((int) Database::scalar('SELECT COUNT(*) FROM operation_form_documents WHERE form_id = :id AND document_type = "signed"', ['id' => $id]) === 0, 'Disguised executable upload must be rejected.');
    $image = tempnam(sys_get_temp_dir(), 'forms-proof-');
    $temporaryFiles[] = $image;
    $canvas = imagecreatetruecolor(2, 2);
    imagepng($canvas, $image);
    foreach ([1, 2] as $attempt) {
        $uploaded = forms_request($cookies['recipient'], 'POST', '/forms/' . $id . '/signed', ['_token' => $recipientToken, 'signed_copy' => new CURLFile($image, 'image/png', 'signed.png')]);
        forms_assert($uploaded['status'] === 302, 'Signed return did not redirect.');
    }
    $documents = Database::fetchAll('SELECT * FROM operation_form_documents WHERE form_id = :id AND document_type = "signed" ORDER BY id', ['id' => $id]);
    forms_assert(count($documents) === 2, 'A new signed copy must retain the previous copy.');
    $document = $documents[0];
    $documentPath = '/forms/' . $id . '/documents/' . $document['id'];
    $preview = forms_request($cookies['issuer'], 'GET', $documentPath);
    forms_assert($preview['status'] === 200 && hash('sha256', $preview['body']) === hash_file('sha256', $image) && str_contains(strtolower($preview['headers']), 'inline;'), 'Issuer must be able to view the protected signed copy.');
    forms_assert(forms_request($cookies['outsider'], 'GET', $documentPath)['status'] === 404, 'Signed copies must reject unrelated users.');
    forms_assert(forms_request($cookies['anonymous'], 'GET', $documentPath)['status'] === 302, 'Signed copies must require authentication.');
    forms_assert(str_contains(strtolower(forms_request($cookies['recipient'], 'GET', $documentPath . '?download=1')['headers']), 'attachment;'), 'Signed download must use attachment headers.');
    forms_assert((int) Database::scalar('SELECT COUNT(*) FROM notifications WHERE notification_type = "operation_form.signed" AND user_id = :issuer', ['issuer' => $users['issuer']]) === 2, 'Issuer must be notified when a signed copy is returned.');
    forms_assert(hash('sha256', forms_request($cookies['issuer'], 'GET', '/forms/' . $id . '/download')['body']) === $originalHash, 'Signed returns must not change the issued Word copy.');
    $confirmPath = '/forms/' . $id . '/documents/' . $documents[1]['id'] . '/confirm';
    forms_assert(forms_request($cookies['recipient'], 'POST', $confirmPath, ['_token' => $recipientToken])['status'] === 403, 'Assignees submit but cannot verify their own signed copy.');
    forms_request($cookies['issuer'], 'POST', $documentPath . '/confirm', ['_token' => $data['_token']]);
    forms_assert(operation_form_latest_signed($id)['confirmed_at'] === null, 'Confirming an outdated copy must not affect the latest upload.');
    foreach ([1, 2] as $attempt) {
        forms_request($cookies['issuer'], 'POST', $confirmPath, ['_token' => $data['_token']]);
    }
    forms_assert((int) operation_form_latest_signed($id)['confirmed_by'] === $users['issuer'], 'Owner must be able to confirm the latest signed copy.');
    forms_assert((int) Database::scalar('SELECT COUNT(*) FROM activity_logs WHERE action = "operation_form.confirmed" AND entity_id = :id', ['id' => $id]) === 1, 'Confirmation retry must not duplicate the audit record.');
    forms_request($cookies['issuer'], 'POST', '/forms/' . $id . '/reschedule', ['_token' => $data['_token'], 'operating_date' => '2026-12-17']);
    forms_assert(empty(Database::scalar('SELECT superseded_by FROM operation_forms WHERE id = :id', ['id' => $id])), 'A returned form cannot be rescheduled.');

    $blankPage = forms_request($cookies['issuer'], 'GET', '/forms/create');
    forms_request($cookies['issuer'], 'POST', '/forms/create', ['_token' => forms_field($blankPage['body'], '_token'), 'submission_token' => forms_field($blankPage['body'], 'submission_token'), 'operating_date' => '2026-12-16']);
    $blankForm = Database::fetch('SELECT * FROM operation_forms WHERE created_by = :id ORDER BY id DESC LIMIT 1', ['id' => $users['issuer']]);
    forms_assert($blankForm['coordinator_name'] === null && $blankForm['daily_rate'] === null && $blankForm['recipient_user_id'] === null, 'Optional fields must remain empty.');
    forms_assert($blankForm['order_number'] !== $form['order_number'], 'A new issue date must create a distinct order.');
    forms_assert(forms_request($cookies['issuer'], 'GET', '/forms/' . $blankForm['id'] . '/documents/' . $document['id'])['status'] === 404, 'A signed file cannot be accessed through a different form.');
    forms_assert(forms_request($cookies['recipient'], 'GET', '/forms/create')['status'] === 302, 'View permission must not grant issuance.');
    $reschedulePath = '/forms/' . $blankForm['id'] . '/reschedule';
    foreach ([1, 2] as $attempt) {
        forms_request($cookies['issuer'], 'POST', $reschedulePath, ['_token' => $data['_token'], 'operating_date' => '2026-12-17']);
    }
    $replacementId = (int) Database::scalar('SELECT superseded_by FROM operation_forms WHERE id = :id', ['id' => $blankForm['id']]);
    $replacement = Database::fetch('SELECT * FROM operation_forms WHERE id = :id', ['id' => $replacementId]);
    forms_assert($replacement !== null && $replacement['operating_date'] === '2026-12-17' && $replacement['coordinator_name'] === null, 'Reschedule must save a distinct replacement preserving blank fields.');
    forms_assert((int) Database::scalar('SELECT COUNT(*) FROM operation_forms WHERE created_by = :id', ['id' => $users['issuer']]) === 3, 'Reschedule retry must not add a second replacement.');
    forms_assert(forms_request($cookies['issuer'], 'GET', '/forms/' . $blankForm['id'] . '/pdf')['status'] === 410, 'Replaced orders must not offer a signing PDF.');
    forms_assert(forms_request($cookies['issuer'], 'POST', '/forms/' . $blankForm['id'] . '/signed', ['_token' => $data['_token'], 'signed_copy' => new CURLFile($image, 'image/png', 'signed.png')])['status'] === 403, 'Replaced orders must reject signed uploads.');
    $ownerUpload = forms_request($cookies['issuer'], 'POST', '/forms/' . $replacementId . '/signed', ['_token' => $data['_token'], 'signed_copy' => new CURLFile($image, 'image/png', 'signed.png')]);
    forms_assert($ownerUpload['status'] === 302 && (int) operation_form_latest_signed($replacementId)['uploaded_by'] === $users['issuer'], 'Owner must be able to return a signed form directly.');
    $documentCount = (int) Database::scalar('SELECT COUNT(*) FROM operation_form_documents');
    forms_assert(backup_validate_operation_form_documents(Database::connection(), base_path()) === $documentCount, 'Recovery validation must include original forms and signed copies.');
    $proofPath = workflow_document_path($document['stored_filename']);
    $heldPath = $proofPath . '.test-missing';
    forms_assert(rename($proofPath, $heldPath), 'Could not exercise missing-file recovery guard.');
    $missingRejected = false;
    try {
        backup_validate_operation_form_documents(Database::connection(), base_path());
    } catch (RuntimeException $exception) {
        $missingRejected = true;
    } finally {
        rename($heldPath, $proofPath);
    }
    forms_assert($missingRejected, 'A missing signed copy must block backup/restore verification.');
    forms_assert(Database::fetchAll('SELECT * FROM item_storage_balances ORDER BY id') === $stockBefore, 'Forms must not change storage balances.');
    forms_assert((int) Database::scalar('SELECT COUNT(*) FROM inventory_movements') === $movementsBefore, 'Forms must not create stock movements.');
    echo "[operation-forms-regression] PASS (PDF, admin assignment, signed return, Owner confirmation, reschedule, retry safety, isolation, unchanged stock)\n";
} finally {
    if ($users !== []) {
        $ids = implode(',', array_map('intval', $users));
        foreach (Database::fetchAll('SELECT document.* FROM operation_form_documents document JOIN operation_forms form ON form.id = document.form_id WHERE form.created_by IN (' . $ids . ')') as $document) {
            @unlink(workflow_document_path($document['stored_filename']));
        }
        Database::execute('DELETE document FROM operation_form_documents document JOIN operation_forms form ON form.id = document.form_id WHERE form.created_by IN (' . $ids . ')');
        Database::execute('DELETE FROM operation_forms WHERE created_by IN (' . $ids . ')');
        Database::execute('DELETE FROM notifications WHERE user_id IN (' . $ids . ') OR actor_user_id IN (' . $ids . ')');
        Database::execute('DELETE FROM inventory_change_events WHERE performed_by IN (' . $ids . ')');
        Database::execute('DELETE FROM activity_logs WHERE user_id IN (' . $ids . ')');
        Database::execute('DELETE FROM user_permissions WHERE user_id IN (' . $ids . ')');
        Database::execute('DELETE FROM persistent_login_tokens WHERE user_id IN (' . $ids . ')');
        Database::execute('DELETE FROM login_attempts WHERE email LIKE :prefix', ['prefix' => strtolower($prefix) . '-%']);
        Database::execute('DELETE FROM users WHERE id IN (' . $ids . ')');
    }
    foreach (array_merge($cookies, $temporaryFiles) as $path) {
        @unlink($path);
    }
}
