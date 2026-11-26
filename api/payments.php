<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function connectDatabase(): PDO
{
    $dsn = getenv('SMART_SWEEP_DSN') ?: 'mysql:host=127.0.0.1;dbname=smart_sweep;charset=utf8mb4';
    $dbUser = getenv('SMART_SWEEP_DB_USER') ?: 'root';
    $dbPassword = getenv('SMART_SWEEP_DB_PASSWORD') ?: '';

    return new PDO($dsn, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function nextPaymentCode(PDO $pdo): string
{
    $statement = $pdo->query("SELECT payment_code FROM payments WHERE payment_code LIKE 'PAY-%'");
    $highestNumber = 0;

    foreach ($statement as $row) {
        if (preg_match('/^PAY-(\d+)$/', (string)$row['payment_code'], $matches)) {
            $highestNumber = max($highestNumber, (int)$matches[1]);
        }
    }

    if ($highestNumber >= 999999) {
        throw new RuntimeException('No more payment numbers are available.');
    }

    return 'PAY-' . str_pad((string)($highestNumber + 1), 4, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $invoiceCode = isset($_GET['invoice']) && is_string($_GET['invoice'])
        ? trim($_GET['invoice'])
        : '';
    if ($invoiceCode === '') {
        respond(400, ['success' => false, 'message' => 'Enter an invoice code.']);
    }

    try {
        $pdo = connectDatabase();
        $statement = $pdo->prepare(
            'SELECT invoice_code AS code, resident_name AS resident, estate, amount, status
             FROM invoices WHERE invoice_code = :invoice_code'
        );
        $statement->execute(['invoice_code' => $invoiceCode]);
        $invoice = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$invoice) {
            respond(404, ['success' => false, 'message' => 'That invoice could not be found.']);
        }

        respond(200, ['success' => true, 'invoice' => $invoice, 'test_mode' => true]);
    } catch (PDOException $exception) {
        error_log('Smart Sweep invoice lookup failed: ' . $exception->getMessage());
        respond(503, [
            'success' => false,
            'message' => 'Payments are unavailable. Start MySQL in XAMPP and make sure the Smart Sweep database is installed.',
        ]);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    respond(405, ['success' => false, 'message' => 'Use GET to find an invoice or POST to record a payment.']);
}

try {
    $input = json_decode((string)file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    respond(400, ['success' => false, 'message' => 'The payment request must be valid JSON.']);
}

if (!is_array($input) || ($input['action'] ?? null) !== 'initiate') {
    respond(400, ['success' => false, 'message' => 'Invalid payment request.']);
}

$invoiceCode = isset($input['invoice_code']) && is_string($input['invoice_code'])
    ? trim($input['invoice_code'])
    : '';
$method = isset($input['method']) && is_string($input['method'])
    ? $input['method']
    : '';
$allowedMethods = ['M-Pesa', 'M-Pesa PayBill', 'Bank Transfer', 'Cash'];

if ($invoiceCode === '' || !in_array($method, $allowedMethods, true)) {
    respond(400, ['success' => false, 'message' => 'Choose a valid invoice and payment method.']);
}

$phone = null;
if ($method === 'M-Pesa') {
    $rawPhone = isset($input['phone']) && is_string($input['phone'])
        ? trim($input['phone'])
        : '';
    $phone = preg_replace('/[\s()-]/', '', $rawPhone);
    if (!is_string($phone) || !preg_match('/^(?:\+?254|0)[17]\d{8}$/', $phone)) {
        respond(400, ['success' => false, 'message' => 'Enter a valid Kenyan mobile number.']);
    }
}

try {
    $pdo = connectDatabase();
    $pdo->beginTransaction();

    $statement = $pdo->prepare(
        'SELECT invoice_code, amount, status FROM invoices WHERE invoice_code = :invoice_code FOR UPDATE'
    );
    $statement->execute(['invoice_code' => $invoiceCode]);
    $invoice = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$invoice) {
        $pdo->rollBack();
        respond(404, ['success' => false, 'message' => 'That invoice could not be found.']);
    }
    if ($invoice['status'] === 'Paid') {
        $pdo->rollBack();
        respond(409, ['success' => false, 'message' => 'This invoice has already been paid.']);
    }

    $completed = $method === 'Cash';
    $paymentCode = nextPaymentCode($pdo);
    $reference = $completed ? null : 'TEST-' . strtoupper(bin2hex(random_bytes(4)));
    $paymentStatus = $completed ? 'Completed' : 'Pending';

    $statement = $pdo->prepare(
        'INSERT INTO payments (payment_code, invoice_code, method, mpesa_ref, reference, status, phone, pay_date, amount)
         VALUES (:payment_code, :invoice_code, :method, NULL, :reference, :status, :phone, :pay_date, :amount)'
    );
    $statement->execute([
        'payment_code' => $paymentCode,
        'invoice_code' => $invoice['invoice_code'],
        'method' => $method,
        'reference' => $reference,
        'status' => $paymentStatus,
        'phone' => $phone,
        'pay_date' => date('j M Y'),
        'amount' => $invoice['amount'],
    ]);

    if ($completed) {
        $statement = $pdo->prepare(
            "UPDATE invoices SET status = 'Paid' WHERE invoice_code = :invoice_code"
        );
        $statement->execute(['invoice_code' => $invoice['invoice_code']]);
    }

    $pdo->commit();
    respond(200, [
        'success' => true,
        'payment_code' => $paymentCode,
        'method' => $method,
        'reference' => $reference,
        'status' => $paymentStatus,
        'amount' => (int)$invoice['amount'],
        'message' => $completed
            ? 'Cash payment recorded in demo mode.'
            : 'Payment recorded as pending in demo mode; no money was moved.',
        'note' => $completed
            ? 'Demo mode: this is a simulated cash payment.'
            : 'No M-Pesa prompt or bank transfer was sent. An accountant must confirm this payment.',
        'test_mode' => true,
    ]);
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Smart Sweep payment recording failed: ' . $exception->getMessage());
    respond(503, [
        'success' => false,
        'message' => 'Payments are unavailable. Start MySQL in XAMPP and make sure the Smart Sweep database is installed.',
    ]);
} catch (RuntimeException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    respond(500, ['success' => false, 'message' => $exception->getMessage()]);
}
