<?php
declare(strict_types=1);

$errors = [];
$success = '';
$residentName = '';
$estate = '';
$amountInput = '';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postString = static fn(string $key): string =>
        isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';

    $residentName = trim($postString('resident_name'));
    $estate = trim($postString('estate'));
    $amountInput = trim($postString('amount'));
    $amount = filter_var($amountInput, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]);

    if ($residentName === '' || strlen($residentName) > 100) {
        $errors[] = 'Enter a resident name (up to 100 characters).';
    }
    if ($estate === '' || strlen($estate) > 80) {
        $errors[] = 'Enter an estate or area (up to 80 characters).';
    }
    if ($amount === false) {
        $errors[] = 'Enter a whole-number amount greater than zero.';
    }

    if (!$errors) {
        $dsn = getenv('SMART_SWEEP_DSN') ?: 'mysql:host=127.0.0.1;dbname=smart_sweep;charset=utf8mb4';
        $dbUser = getenv('SMART_SWEEP_DB_USER') ?: 'root';
        $dbPassword = getenv('SMART_SWEEP_DB_PASSWORD') ?: '';

        try {
            $pdo = new PDO($dsn, $dbUser, $dbPassword, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            for ($attempt = 0; $attempt < 3; $attempt++) {
                $invoiceCode = nextInvoiceCode($pdo);
                try {
                    $statement = $pdo->prepare(
                        'INSERT INTO invoices (invoice_code, resident_name, estate, amount, status)
                         VALUES (:invoice_code, :resident_name, :estate, :amount, :status)'
                    );
                    $statement->execute([
                        'invoice_code' => $invoiceCode,
                        'resident_name' => $residentName,
                        'estate' => $estate,
                        'amount' => $amount,
                        'status' => 'Unpaid',
                    ]);
                    $success = "Invoice {$invoiceCode} was created.";
                    break;
                } catch (PDOException $exception) {
                    $isDuplicate = ($exception->errorInfo[1] ?? null) === 1062
                        || $exception->getCode() === '23000';
                    if (!$isDuplicate || $attempt === 2) {
                        throw $exception;
                    }
                }
            }

            $invoices = $pdo->query(
                'SELECT invoice_code, resident_name, estate, amount, status
                 FROM invoices ORDER BY id DESC LIMIT 10'
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            error_log('Smart Sweep invoice generation failed: ' . $exception->getMessage());
            http_response_code(500);
            $errors[] = 'The invoice could not be saved. Check that MySQL is running and the database connection is configured.';
            $invoices = [];
        } catch (RuntimeException $exception) {
            $errors[] = 'No more invoice numbers are available. Contact the system administrator.';
            $invoices = [];
        }
    } else {
        $invoices = [];
    }
} else {
    $invoices = [];
    $dsn = getenv('SMART_SWEEP_DSN') ?: 'mysql:host=127.0.0.1;dbname=smart_sweep;charset=utf8mb4';
    $dbUser = getenv('SMART_SWEEP_DB_USER') ?: 'root';
    $dbPassword = getenv('SMART_SWEEP_DB_PASSWORD') ?: '';

    try {
        $pdo = new PDO($dsn, $dbUser, $dbPassword, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $invoices = $pdo->query(
            'SELECT invoice_code, resident_name, estate, amount, status
             FROM invoices ORDER BY id DESC LIMIT 10'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        error_log('Smart Sweep invoice list failed: ' . $exception->getMessage());
        http_response_code(500);
        $errors[] = 'Invoices could not be loaded. Check that MySQL is running and the database connection is configured.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Billing — Smart Sweep</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page">
    <div class="sidebar">
        <div class="logo">
            <img class="logo-img" src="img/smart-sweep-logo.png" alt="Smart Sweep logo">
            <div class="logo-name">Smart Sweep</div>
            <div class="logo-small">Garbage Management</div>
        </div>
        <div class="menu">
            <div class="menu-title">MENU</div>
            <a href="dashboard.html">Dashboard</a>
            <a href="about.html">About</a>
            <a href="bins.html">Smart Bins</a>
            <a href="alerts.html">Alerts</a>
            <a href="routes.html">Routes</a>
            <a href="reports.html">Reports</a>
            <a href="billing.php" class="active">Generate Billing</a>
            <a href="pay.html">Pay Invoice</a>
            <a href="users.html">Users</a>
        </div>
        <div class="logout">
            <a href="logout.html">Sign out</a>
        </div>
    </div>

    <div class="main">
        <div class="top">
            <div class="user">Accountant<small>Billing</small></div>
            <h1>Generate Billing</h1>
        </div>

        <div class="content">
            <div class="box">
                <div class="box-head"><h2>Create a resident invoice</h2></div>
                <?php if ($success !== ''): ?>
                    <p class="demo"><?= h($success) ?></p>
                <?php endif; ?>
                <?php if ($errors): ?>
                    <div class="demo">
                        <?php foreach ($errors as $error): ?>
                            <p><?= h($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="billing.php" method="post">
                    <div class="field">
                        <label for="resident_name">Resident name</label>
                        <input type="text" id="resident_name" name="resident_name" maxlength="100"
                               value="<?= h($residentName) ?>" required>
                    </div>
                    <div class="field">
                        <label for="estate">Estate / Area</label>
                        <input type="text" id="estate" name="estate" maxlength="80"
                               value="<?= h($estate) ?>" required>
                    </div>
                    <div class="field">
                        <label for="amount">Amount (KSh)</label>
                        <input type="number" id="amount" name="amount" min="1" max="2147483647" step="1"
                               value="<?= h($amountInput) ?>" required>
                    </div>
                    <button type="submit" class="btn">Generate Invoice</button>
                </form>
            </div>

            <div class="box">
                <div class="box-head"><h2>Latest invoices</h2></div>
                <?php if ($invoices): ?>
                    <table>
                        <tr>
                            <th>INVOICE</th><th>RESIDENT</th><th>ESTATE</th>
                            <th class="num">AMOUNT (KSH)</th><th>STATUS</th>
                        </tr>
                        <?php foreach ($invoices as $invoice): ?>
                            <tr>
                                <td><b><?= h((string)$invoice['invoice_code']) ?></b></td>
                                <td><?= h((string)$invoice['resident_name']) ?></td>
                                <td><?= h((string)$invoice['estate']) ?></td>
                                <td class="num"><?= number_format((int)$invoice['amount']) ?></td>
                                <td><span class="badge orange"><?= h((string)$invoice['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php elseif (!$errors): ?>
                    <p>No invoices have been generated yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
