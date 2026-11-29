<?php
declare(strict_types=1);

function nextInvoiceCode(PDO $pdo): string
{
    $statement = $pdo->query("SELECT invoice_code FROM invoices WHERE invoice_code LIKE 'INV-%'");
    $highestNumber = 0;

    foreach ($statement as $row) {
        if (preg_match('/^INV-(\d+)$/', (string)$row['invoice_code'], $matches)) {
            $highestNumber = max($highestNumber, (int)$matches[1]);
        }
    }

    if ($highestNumber >= 999999) {
        throw new RuntimeException('Invoice number limit reached.');
    }

    return 'INV-' . str_pad((string)($highestNumber + 1), 4, '0', STR_PAD_LEFT);
}
