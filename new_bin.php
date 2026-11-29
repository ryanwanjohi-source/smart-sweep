<?php
declare(strict_types=1);

$errors = [];
$success = '';
$binCode = '';
$invoiceCode = '';
$location = '';
$wasteType = '';
$residentEmail = '';
$invoiceDetails = null;
$bins = [];

require_once __DIR__ . '/lib/invoice.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function nextBinCode(PDO $pdo): string
{
    $statement = $pdo->query("SELECT bin_code FROM bins WHERE bin_code LIKE 'NRB-%'");
    $highestNumber = 0;

    foreach ($statement as $row) {
        if (preg_match('/^NRB-(\d+)$/', (string)$row['bin_code'], $matches)) {
            $highestNumber = max($highestNumber, (int)$matches[1]);
        }
    }

    if ($highestNumber >= 999999) {
        throw new RuntimeException('No more bin codes are available. Contact the system administrator.');
    }

    return 'NRB-' . str_pad((string)($highestNumber + 1), 3, '0', STR_PAD_LEFT);
}

$dsn = getenv('SMART_SWEEP_DSN') ?: 'mysql:host=127.0.0.1;dbname=smart_sweep;charset=utf8mb4';
$dbUser = getenv('SMART_SWEEP_DB_USER') ?: 'root';
$dbPassword = getenv('SMART_SWEEP_DB_PASSWORD') ?: '';

try {
    $pdo = new PDO($dsn, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postString = static fn(string $key): string =>
            isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';

        $location = trim($postString('location'));
        $wasteType = trim($postString('waste_type'));
        $residentEmail = strtolower(trim($postString('resident_email')));
        $allowedWasteTypes = ['General', 'Dry Recyclables', 'Wet Organic', 'Metallic'];

        if ($location === '' || strlen($location) > 120) {
            $errors[] = 'Enter a location (up to 120 characters).';
        }
        if (!in_array($wasteType, $allowedWasteTypes, true)) {
            $errors[] = 'Choose a valid waste type.';
        }
        if (!filter_var($residentEmail, FILTER_VALIDATE_EMAIL) || strlen($residentEmail) > 254) {
            $errors[] = 'Sign in again before registering a bin so the invoice can be assigned to your account.';
        }

        if (!$errors) {
            $residentStatement = $pdo->prepare(
                'SELECT full_name, estate
                 FROM users
                 WHERE email = :email AND role = :role
                 LIMIT 1'
            );
            $residentStatement->execute([
                'email' => $residentEmail,
                'role' => 'Resident',
            ]);
            $resident = $residentStatement->fetch(PDO::FETCH_ASSOC);

            if (!$resident) {
                $errors[] = 'The signed-in account is not a resident. Sign in with a resident account and try again.';
            }
        }

        if (!$errors) {
            $invoiceEstate = trim((string)($resident['estate'] ?? ''));
            if ($invoiceEstate === '') {
                $invoiceEstate = substr($location, 0, 80);
            }

            for ($attempt = 0; $attempt < 3; $attempt++) {
                $binCode = nextBinCode($pdo);
                $invoiceCode = nextInvoiceCode($pdo);
                try {
                    $pdo->beginTransaction();
                    $statement = $pdo->prepare(
                        'INSERT INTO bins (bin_code, location, waste_type, fill_level, weight_kg, status)
                         VALUES (:bin_code, :location, :waste_type, NULL, NULL, :status)'
                    );
                    $statement->execute([
                        'bin_code' => $binCode,
                        'location' => $location,
                        'waste_type' => $wasteType,
                        'status' => 'Offline',
                    ]);
                    $invoiceStatement = $pdo->prepare(
                        'INSERT INTO invoices (invoice_code, bin_code, resident_name, estate, amount, status)
                         VALUES (:invoice_code, :bin_code, :resident_name, :estate, :amount, :status)'
                    );
                    $invoiceStatement->execute([
                        'invoice_code' => $invoiceCode,
                        'bin_code' => $binCode,
                        'resident_name' => $resident['full_name'],
                        'estate' => $invoiceEstate,
                        'amount' => 1500,
                        'status' => 'Unpaid',
                    ]);
                    $pdo->commit();

                    header(
                        'Location: new_bin.php?bin=' . rawurlencode($binCode) . '&invoice=' . rawurlencode($invoiceCode),
                        true,
                        303
                    );
                    exit;
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $isDuplicate = ($exception->errorInfo[1] ?? null) === 1062
                        || $exception->getCode() === '23000';
                    if (!$isDuplicate || $attempt === 2) {
                        throw $exception;
                    }
                }
            }
        }
    } elseif (isset($_GET['bin'], $_GET['invoice'])
        && is_string($_GET['bin']) && is_string($_GET['invoice'])
        && preg_match('/^NRB-\d{3,6}$/D', $_GET['bin'])
        && preg_match('/^INV-\d{4,6}$/D', $_GET['invoice'])) {
        $statement = $pdo->prepare(
            'SELECT i.invoice_code, i.bin_code, i.resident_name, i.estate, i.amount, i.status,
                    b.location, b.waste_type
             FROM invoices i
             INNER JOIN bins b ON b.bin_code = i.bin_code
             WHERE i.invoice_code = :invoice_code AND i.bin_code = :bin_code
             LIMIT 1'
        );
        $statement->execute([
            'invoice_code' => $_GET['invoice'],
            'bin_code' => $_GET['bin'],
        ]);
        $invoiceDetails = $statement->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($invoiceDetails) {
            $binCode = (string)$invoiceDetails['bin_code'];
            $invoiceCode = (string)$invoiceDetails['invoice_code'];
            $success = "Bin {$binCode} is registered. Invoice {$invoiceCode} is ready to download.";
        } else {
            $errors[] = 'The registered bin invoice could not be found.';
        }
    }

    $bins = $pdo->query(
        'SELECT bin_code, location, waste_type, fill_level, weight_kg, status
         FROM bins ORDER BY id DESC LIMIT 10'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Smart Sweep bin registration failed: ' . $exception->getMessage());
    http_response_code(500);
    $errors[] = 'The bin and invoice could not be saved or loaded. Check that MySQL is running and the database connection is configured.';
} catch (RuntimeException $exception) {
    $errors[] = $exception->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register a Bin — Smart Sweep</title>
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
            <div class="menu-title">RESIDENT</div>
            <a href="dashboard.html">Dashboard</a>
            <a href="bins.html">Smart Bins</a>
            <a href="register_bin.html" class="active">Register a Bin</a>
            <a href="pay.html">Pay Invoice</a>
            <a href="reviews.html">Reviews</a>
        </div>
        <div class="logout">
            <a href="logout.html">Sign out</a>
        </div>
    </div>

    <div class="main">
        <div class="top">
            <div class="user">David Kamau<small>Dispatcher</small></div>
            <h1>Register a Smart Bin</h1>
        </div>

        <div class="content">
            <div class="box">
                <div class="box-head"><h2>New bin details</h2></div>
                <?php if ($success !== ''): ?>
                    <div class="demo" role="status">
                        <p><?= h($success) ?></p>
                        <?php if ($invoiceDetails): ?>
                            <p>Invoice amount: KSh <?= number_format((int)$invoiceDetails['amount']) ?> — <?= h((string)$invoiceDetails['status']) ?></p>
                            <a class="btn" id="download-invoice" href="download_invoice.php?code=<?= rawurlencode($invoiceCode) ?>">
                                Download invoice PDF
                            </a>
                            <script>
                                window.addEventListener('load', () => document.getElementById('download-invoice').click());
                            </script>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if ($errors): ?>
                    <div class="demo">
                        <?php foreach ($errors as $error): ?>
                            <p><?= h($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <p><a class="btn btn-white" href="bins.html">Back to Smart Bins</a></p>
                <p class="demo">Bin code: assigned automatically</p>
                <form action="new_bin.php" method="post">
                    <input type="hidden" id="resident_email" name="resident_email" value="<?= h($residentEmail) ?>">
                    <div class="field">
                        <label for="location">Location</label>
                        <input type="text" id="location" name="location" maxlength="120"
                               placeholder="e.g. Kilimani, Yaya Centre" value="<?= h($location) ?>" required>
                    </div>
                    <div class="field">
                        <label for="waste_type">Waste type</label>
                        <select id="waste_type" name="waste_type" required>
                            <option value="">Choose a waste type</option>
                            <?php foreach (['General', 'Dry Recyclables', 'Wet Organic', 'Metallic'] as $type): ?>
                                <option value="<?= h($type) ?>"<?= $wasteType === $type ? ' selected' : '' ?>>
                                    <?= h($type) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn">Register Bin</button>
                </form>
            </div>

            <div class="box">
                <div class="box-head"><h2>Recently registered bins</h2></div>
                <?php if ($bins): ?>
                    <table>
                        <tr>
                            <th>BIN CODE</th><th>LOCATION</th><th>WASTE TYPE</th>
                            <th>FILL LEVEL</th><th class="num">WEIGHT (KG)</th><th>STATUS</th>
                        </tr>
                        <?php foreach ($bins as $bin): ?>
                            <tr>
                                <td><b><?= h((string)$bin['bin_code']) ?></b></td>
                                <td><?= h((string)$bin['location']) ?></td>
                                <td><?= h((string)$bin['waste_type']) ?></td>
                                <td><?= $bin['fill_level'] === null ? '—' : h((string)$bin['fill_level']) . '%' ?></td>
                                <td class="num"><?= $bin['weight_kg'] === null ? '—' : h((string)$bin['weight_kg']) ?></td>
                                <td><span class="badge grey"><?= h((string)$bin['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p>No bins are registered yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="js/current_user.js" defer></script>
<script src="js/register_bin.js" defer></script>
</body>
</html>
