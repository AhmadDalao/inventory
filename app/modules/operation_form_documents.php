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
    $pdf = new \Mpdf\Mpdf(['format' => 'A4', 'default_font' => 'dejavusans', 'tempDir' => base_path('storage/tmp/forms-pdf')]);
    $pdf->SetTitle((string) $form['order_number']);
    $addPage = static function (int $page) use ($pdf): void {
        $pdf->AddPage();
        $pdf->Image(base_path('assets/images/forms/dj-operating-' . $page . '.png'), 0, 0, 210, 297);
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect(69, 4, 42, 11.7, 'F');
        $pdf->Image(kona_official_logo_path(), 71, 5, 38);
    };
    $addPage(1);
    $slots = [
        'order' => [91, 29.4, 53], 'date' => [9.7, 29.4, 49],
        'coordinator' => [91, 36.4, 53], 'identity' => [9.7, 36.4, 49],
        'from' => [116, 45.1, 21], 'to' => [88.5, 45.1, 18], 'rate' => [9.7, 45.1, 49],
    ];
    foreach (operation_form_print_values($form) as $key => $value) {
        if ($value === '') {
            continue;
        }
        [$x, $y, $width] = $slots[$key];
        $direction = preg_match('/\p{Arabic}/u', $value) ? 'rtl' : 'ltr';
        $pdf->WriteFixedPosHTML('<div dir="' . $direction . '" style="text-align:center;font-size:9pt">' . e($value) . '</div>', $x, $y, $width, 6.5, 'auto');
    }
    $addPage(2);
    return $pdf->Output('', 'S');
}

function generate_operation_form_docx(array $form, string $destination): void
{
    if (!copy(base_path('app/templates/forms/dj-operating.docx'), $destination)) {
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
        $cells = $xpath->query('(/w:document/w:body/w:tbl)[1]/w:tr/w:tc');
        if ($cells === false || $cells->length !== 6) {
            throw new RuntimeException('The operating form header must contain six fields.');
        }
        $values = operation_form_print_values($form);
        $texts = [
            ['رقم أمر التشغيل: ', $values['order']],
            ['تاريخ التشغيل: ', $values['date']],
            ['اسم المنسق: ', $values['coordinator']],
            ['رقم الهوية / الإقامة: ', $values['identity']],
            ['ساعات التشغيل من: ', $values['from'] !== '' ? $values['from'] : '          ', '                      إلى: ', $values['to']],
            ['المقابل اليومي: ', $values['rate']],
        ];
        foreach ($cells as $index => $cell) {
            $paragraph = $xpath->query('./w:p', $cell)->item(0);
            if (!$paragraph instanceof DOMElement) {
                throw new RuntimeException('The operating form field is missing.');
            }
            $labelProperties = $xpath->query('./w:r/w:rPr', $paragraph)->item(0)?->cloneNode(true);
            foreach (iterator_to_array($paragraph->childNodes) as $child) {
                if ($child->localName !== 'pPr') {
                    $paragraph->removeChild($child);
                }
            }
            foreach ($texts[$index] as $part => $value) {
                $run = $document->createElementNS($namespace, 'w:r');
                if ($part % 2 === 0 && $labelProperties !== null) {
                    $run->appendChild($labelProperties->cloneNode(true));
                } else {
                    $properties = $document->createElementNS($namespace, 'w:rPr');
                    foreach (['sz', 'szCs'] as $property) {
                        $size = $document->createElementNS($namespace, 'w:' . $property);
                        $size->setAttributeNS($namespace, 'w:val', '20');
                        $properties->appendChild($size);
                    }
                    $rtl = $document->createElementNS($namespace, 'w:rtl');
                    $rtl->setAttributeNS($namespace, 'w:val', $index === 2 ? '1' : '0');
                    $properties->appendChild($rtl);
                    $run->appendChild($properties);
                }
                $text = $document->createElementNS($namespace, 'w:t');
                $text->setAttribute('xml:space', 'preserve');
                $text->appendChild($document->createTextNode($value));
                $run->appendChild($text);
                $paragraph->appendChild($run);
            }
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
