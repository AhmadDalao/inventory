<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/helpers.php';
require dirname(__DIR__) . '/app/modules/operation_form_documents.php';
require dirname(__DIR__) . '/app/modules/operation_forms.php';

function assert_operation_form(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$blank = ['order_number' => 'DJ-20261203-000001', 'operating_date' => '2026-12-03'];
assert_operation_form(operation_form_input_errors($blank) === [], 'Only the operating date is mandatory.');
assert_operation_form(operation_form_print_values($blank)['rate'] === '', 'Blank daily rate must stay blank.');
assert_operation_form(operation_form_print_values($blank + ['daily_rate' => ''])['rate'] === '', 'Empty posted daily rate must stay blank.');
assert_operation_form(operation_form_print_values($blank + ['daily_rate' => '0'])['rate'] === '0.00', 'An explicit zero daily rate must be retained.');
foreach ([['operating_date' => '2026-02-30'], ['time_from' => '25:00'], ['time_to' => '9:99'], ['daily_rate' => '-1'], ['daily_rate' => '1.001'], ['coordinator_name' => str_repeat('x', 81)], ['identity_number' => "123\n456"]] as $invalid) {
    assert_operation_form(operation_form_input_errors(array_replace($blank, $invalid)) !== [], 'Invalid operating form input was accepted.');
}
assert_operation_form(operation_form_input_errors($blank + ['time_from' => '23:00', 'time_to' => '02:00']) === [], 'Overnight operating shifts are valid.');
foreach ([1, 2] as $page) {
    $image = getimagesize(base_path('assets/images/forms/dj-operating-' . $page . '.png'));
    assert_operation_form($image !== false && $image[0] === 1414 && $image[1] === 2000, 'Both original print pages must be present.');
}
$stylesheet = file_get_contents(base_path('assets/css/domains/forms.css'));
assert_operation_form(str_contains($stylesheet, '@page operation-form') && !preg_match('/@page\s*\{/', $stylesheet), 'Forms must use a named print page, never change printing for other modules.');

$values = $blank + ['coordinator_name' => 'أحمد علي & <DJ>', 'identity_number' => '1234567890', 'time_from' => '18:30', 'time_to' => '23:45', 'daily_rate' => '500.50'];
$path = tempnam(sys_get_temp_dir(), 'kona-form-');
try {
    generate_operation_form_docx($values, $path);
    $template = new ZipArchive();
    $generated = new ZipArchive();
    assert_operation_form($template->open(base_path('app/templates/forms/dj-operating.docx')) === true, 'Template must open.');
    assert_operation_form($generated->open($path) === true, 'Generated Word form must open.');
    assert_operation_form($template->numFiles === $generated->numFiles, 'No template parts may be removed.');
    for ($index = 0; $index < $template->numFiles; $index++) {
        $name = $template->getNameIndex($index);
        if ($name !== 'word/document.xml') {
            assert_operation_form($template->getFromName($name) === $generated->getFromName($name), 'Changed template part: ' . $name);
        }
    }
    $source = new DOMDocument();
    $source->loadXML($template->getFromName('word/document.xml'), LIBXML_NONET);
    $output = new DOMDocument();
    $output->loadXML($generated->getFromName('word/document.xml'), LIBXML_NONET);
    $sourcePath = new DOMXPath($source);
    $outputPath = new DOMXPath($output);
    foreach ([$sourcePath, $outputPath] as $xpath) {
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    }
    foreach (operation_form_print_values($values) as $value) {
        assert_operation_form(str_contains($output->textContent, $value), 'Generated form is missing a header value.');
    }
    foreach ([$sourcePath, $outputPath] as $xpath) {
        $firstTable = $xpath->query('(/w:document/w:body/w:tbl)[1]')->item(0);
        $firstTable->parentNode->removeChild($firstTable);
    }
    assert_operation_form($source->C14N() === $output->C14N(), 'Instructions, equipment checks, and signature areas must remain unchanged.');
    $template->close();
    $generated->close();
} finally {
    @unlink($path);
}
echo "[operation-forms-contract] PASS (optional fields, validation, XML escaping, unchanged template parts/manual sections)\n";
