<?php
declare(strict_types=1);

$invoiceCode = isset($_GET['code']) && is_string($_GET['code']) ? trim($_GET['code']) : '';
if (!preg_match('/^INV-\d{4,6}$/D', $invoiceCode)) {
    http_response_code(400);
    exit('A valid invoice code is required.');
}

$dsn = getenv('SMART_SWEEP_DSN') ?: 'mysql:host=127.0.0.1;dbname=smart_sweep;charset=utf8mb4';
$dbUser = getenv('SMART_SWEEP_DB_USER') ?: 'root';
$dbPassword = getenv('SMART_SWEEP_DB_PASSWORD') ?: '';

try {
    $pdo = new PDO($dsn, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $statement = $pdo->prepare(
        'SELECT i.invoice_code, i.bin_code, i.resident_name, i.estate, i.amount, i.status,
                b.location, b.waste_type
         FROM invoices i
         INNER JOIN bins b ON b.bin_code = i.bin_code
         WHERE i.invoice_code = :invoice_code
         LIMIT 1'
    );
    $statement->execute(['invoice_code' => $invoiceCode]);
    $invoice = $statement->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Smart Sweep invoice PDF generation failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The invoice could not be loaded. Check the database connection.');
}

if (!$invoice) {
    http_response_code(404);
    exit('The invoice could not be found.');
}

$toPdfEncoding = static function (string $value): string {
    $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
    return $converted === false ? $value : $converted;
};
$escapePdfText = static function (string $value): string {
    $value = preg_replace('/[^\x20-\x7E\x80-\xFF]/', '?', $value) ?? '';
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
};

$lines = [
    'SMART SWEEP - BIN REGISTRATION INVOICE',
    'Invoice code: ' . $invoice['invoice_code'],
    'Bin code: ' . $invoice['bin_code'],
    'Billed to: ' . $invoice['resident_name'],
    'Estate / area: ' . $invoice['estate'],
    'Bin location: ' . $invoice['location'],
    'Waste type: ' . $invoice['waste_type'],
    'Amount due: KSh ' . number_format((int)$invoice['amount']),
    'Status: ' . $invoice['status'],
    'Issued: ' . date('d M Y'),
    '',
    'Use the invoice code on the Smart Sweep Pay Invoice page.',
];

$content = "BT\n/F1 18 Tf\n50 790 Td\n(" . $escapePdfText($toPdfEncoding(array_shift($lines))) . ") Tj\n/F1 12 Tf\n";
foreach ($lines as $line) {
    foreach (explode("\n", wordwrap($toPdfEncoding($line), 78, "\n", true)) as $wrappedLine) {
        $content .= "0 -28 Td\n(" . $escapePdfText($wrappedLine) . ") Tj\n";
    }
}
$content .= "ET\n";

$objects = [
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
    '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream",
];

$pdf = "%PDF-1.4\n";
$offsets = [0];
foreach ($objects as $index => $object) {
    $offsets[] = strlen($pdf);
    $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
}

$xrefOffset = strlen($pdf);
$pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
foreach (array_slice($offsets, 1) as $offset) {
    $pdf .= sprintf("%010d 00000 n \n", $offset);
}
$pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
$pdf .= "startxref\n" . $xrefOffset . "\n%%EOF\n";

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $invoiceCode . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
