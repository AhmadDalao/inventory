<?php
declare(strict_types=1);

function operation_form_print_values(array $form): array
{
    return [
        'order' => (string) $form['order_number'],
        'date' => (string) $form['operating_date'],
        'coordinator' => (string) ($form['coordinator_name'] ?? ''),
        'identity' => (string) ($form['identity_number'] ?? ''),
        'from' => substr((string) ($form['time_from'] ?? ''), 0, 5),
        'to' => substr((string) ($form['time_to'] ?? ''), 0, 5),
        'rate' => isset($form['daily_rate']) && $form['daily_rate'] !== '' ? number_format((float) $form['daily_rate'], 2, '.', '') : '',
    ];
}

function operation_form_pdf_payload(array $form): string
{
    $arial = base_path('storage/files/operation-form-fonts');
    $hasArial = is_file($arial . '/Arial.TTF') && is_file($arial . '/Arialbd.TTF');
    $fontDirs = (new \Mpdf\Config\ConfigVariables())->getDefaults()['fontDir'];
    $fonts = (new \Mpdf\Config\FontVariables())->getDefaults()['fontdata'];
    $font = $hasArial ? 'arial' : 'dejavusans';
    $pdf = new \Mpdf\Mpdf([
        'format' => 'A4',
        'margin_left' => 16.5, 'margin_right' => 16.5, 'margin_top' => 27.5, 'margin_bottom' => 15.5,
        'margin_header' => 7, 'margin_footer' => 7,
        'default_font' => $font,
        'fontDir' => $hasArial ? [...$fontDirs, $arial] : $fontDirs,
        'fontdata' => $hasArial ? $fonts + ['arial' => ['R' => 'Arial.TTF', 'B' => 'Arialbd.TTF', 'useOTL' => 0xFF]] : $fonts,
        'tempDir' => base_path('storage/tmp/forms-pdf'),
    ]);
    $values = operation_form_print_values($form);
    $pdf->SetTitle($values['order']);
    $pdf->SetHTMLHeader('<table width="100%" style="border-bottom:1px solid #dca015">'
        . '<tr><td align="center" style="padding-bottom:2mm"><img width="174" src="' . e(kona_official_logo_path()) . '" alt="KONA"></td></tr></table>');
    $pdf->SetHTMLFooter('<table width="100%" style="border-top:1px solid #ccc;color:#666;font-size:8pt">'
        . '<tr><td dir="rtl" align="center" style="padding-top:2mm">صفحة {PAGENO} من {nbpg}</td></tr></table>');
    ob_start();
    try {
        require base_path('app/templates/forms/dj-operating-pdf.php');
        $pdf->WriteHTML((string) ob_get_contents());
    } finally {
        ob_end_clean();
    }
    return $pdf->Output('', 'S');
}

function generate_operation_form_docx(array $form, string $destination): void
{
    if (!copy(base_path('app/templates/forms/dj-operating-arial.docx'), $destination)) {
        throw new RuntimeException('Could not copy the operating form template.');
    }

    $zip = new ZipArchive();
    $opened = false;
    try {
        if ($zip->open($destination) !== true) {
            throw new RuntimeException('Could not open the operating form template.');
        }
        $opened = true;
        $xml = $zip->getFromName('word/document.xml');
        $document = new DOMDocument();
        $document->preserveWhiteSpace = true;
        if (!is_string($xml) || !$document->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('The operating form template is invalid.');
        }
        $namespace = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', $namespace);
        foreach (operation_form_print_values($form) as $key => $value) {
            $fields = $xpath->query('(/w:document/w:body/w:tbl)[1]//w:t[.="{{' . $key . '}}"]');
            if ($fields === false || $fields->length !== 1) {
                throw new RuntimeException('The operating form is missing a unique field: ' . $key);
            }
            $field = $fields->item(0);
            $field->setAttribute('xml:space', 'preserve');
            $isArabic = preg_match('/\p{Arabic}/u', $value) === 1;
            $rtl = $xpath->query('../w:rPr/w:rtl', $field)->item(0);
            $rtl?->setAttributeNS($namespace, 'w:val', $isArabic ? '1' : '0');
            $field->textContent = $value === '' ? '' : ($isArabic ? ' ' . $value : " \u{200E}" . $value . "\u{200E}");
        }
        if (!$zip->addFromString('word/document.xml', $document->saveXML())) {
            throw new RuntimeException('Could not fill the operating form.');
        }
        $closed = $zip->close();
        $opened = false;
        if (!$closed) {
            throw new RuntimeException('Could not save the operating form.');
        }
    } catch (Throwable $exception) {
        if ($opened) {
            @$zip->close();
        }
        @unlink($destination);
        throw $exception;
    }
}

function operation_form_store_document(int $formId, string $type, string $filename, string $originalName, string $mime): void
{
    Database::execute(
        'INSERT INTO operation_form_documents (form_id, document_type, original_filename, stored_filename, mime_type, file_size, uploaded_by, created_at)
         VALUES (:form_id, :type, :original_name, :filename, :mime, :size, :user_id, NOW())',
        [
            'form_id' => $formId, 'type' => $type, 'original_name' => $originalName,
            'filename' => $filename, 'mime' => $mime,
            'size' => (int) filesize(workflow_document_path($filename)), 'user_id' => (int) Auth::id(),
        ]
    );
}

function operation_form_send_document(array $document, bool $inline = false): never
{
    $path = workflow_document_path((string) $document['stored_filename']);
    if (!is_file($path)) {
        abort(404, 'The saved document is missing. Contact the owner.');
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if ($inline) {
        send_inline_file_headers($document['mime_type'], $document['original_filename'], (int) filesize($path));
    } else {
        send_download_headers($document['mime_type'], $document['original_filename'], (int) filesize($path));
    }
    readfile($path);
    exit;
}
