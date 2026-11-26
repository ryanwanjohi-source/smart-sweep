<?php
declare(strict_types=1);

$errors = [];
$success = '';
$routeName = '';
$driver = '';
$vehicle = '';
$stops = '';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function nextRouteCode(PDO $pdo): string
{
    $statement = $pdo->query("SELECT route_code FROM routes WHERE route_code LIKE 'R-%'");
    $highestNumber = 0;

    foreach ($statement as $row) {
        if (preg_match('/^R-(\d+)$/', (string)$row['route_code'], $matches)) {
            $highestNumber = max($highestNumber, (int)$matches[1]);
        }
    }

    if ($highestNumber >= 99999999) {
        throw new RuntimeException('Route number limit reached.');
    }

    return 'R-' . str_pad((string)($highestNumber + 1), 2, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    $errors[] = 'Open the schedule route form and submit it to create a route.';
} else {
    $postString = static fn(string $key): string =>
        isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';

    $routeName = trim($postString('name'));
    $driver = trim($postString('driver'));
    $vehicle = trim($postString('vehicle'));
    $stops = trim($postString('stops'));

    if ($routeName === '' || strlen($routeName) > 120) {
        $errors[] = 'Enter a route name (up to 120 characters).';
    }
    if ($driver === '' || strlen($driver) > 60) {
        $errors[] = 'Enter a driver name (up to 60 characters).';
    }
    if ($vehicle === '' || strlen($vehicle) > 20) {
        $errors[] = 'Enter a vehicle registration (up to 20 characters).';
    }
    if ($stops === '' || strlen($stops) > 255) {
        $errors[] = 'Enter the route stops in visit order (up to 255 characters).';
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
                $routeCode = nextRouteCode($pdo);
                try {
                    $statement = $pdo->prepare(
                        'INSERT INTO routes (route_code, name, driver, vehicle, status, stops)
                         VALUES (:route_code, :name, :driver, :vehicle, :status, :stops)'
                    );
                    $statement->execute([
                        'route_code' => $routeCode,
                        'name' => $routeName,
                        'driver' => $driver,
                        'vehicle' => $vehicle,
                        'status' => 'Planned',
                        'stops' => $stops,
                    ]);
                    $success = "Route {$routeCode} — {$routeName} has been scheduled as Planned.";
                    break;
                } catch (PDOException $exception) {
                    $isDuplicate = ($exception->errorInfo[1] ?? null) === 1062
                        || $exception->getCode() === '23000';
                    if (!$isDuplicate || $attempt === 2) {
                        throw $exception;
                    }
                }
            }
        } catch (PDOException $exception) {
            error_log('Smart Sweep route scheduling failed: ' . $exception->getMessage());
            http_response_code(500);
            $errors[] = 'The route could not be saved. Check that MySQL is running and the database connection is configured.';
        } catch (RuntimeException $exception) {
            $errors[] = 'No more route numbers are available. Contact the system administrator.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Route Scheduled — Smart Sweep</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="login-page">
        <div class="login-box">
            <img class="login-logo" src="img/smart-sweep-logo.png" alt="Smart Sweep - Smart Waste Management">
            <h1><?= $success !== '' ? 'Route scheduled' : 'Route not scheduled' ?></h1>
            <?php if ($success !== ''): ?>
                <p class="demo"><?= h($success) ?></p>
                <p><b>Driver:</b> <?= h($driver) ?></p>
                <p><b>Vehicle:</b> <?= h($vehicle) ?></p>
                <p><b>Stops:</b> <?= h($stops) ?></p>
            <?php else: ?>
                <div class="demo">
                    <?php foreach ($errors as $error): ?>
                        <p><?= h($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="login-links">
                <a href="routes.html">Back to Routes</a>
                <a href="schedule_route.html" class="right">Schedule another route</a>
            </div>
        </div>
    </div>
</body>
</html>
