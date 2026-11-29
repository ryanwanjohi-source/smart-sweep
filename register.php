<?php
declare(strict_types=1);

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    $errors[] = 'Submit the signup form to register an account.';
} else {
    $postString = static fn(string $key): string =>
        isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';

    $fullName = trim($postString('fullname'));
    $username = trim($postString('username'));
    $phone = trim($postString('phone'));
    $email = strtolower(trim($postString('email')));
    $estate = trim($postString('estate'));
    $password = $postString('password');
    $confirm = $postString('confirm');

    if ($fullName === '' || strlen($fullName) > 100) {
        $errors[] = 'Enter your name (up to 100 characters).';
    }
    if ($username === '' || strlen($username) > 50) {
        $errors[] = 'Enter a username (up to 50 characters).';
    }
    if ($phone === '' || strlen($phone) > 20) {
        $errors[] = 'Enter a phone number (up to 20 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $errors[] = 'Enter a valid email address (up to 254 characters).';
    }
    if ($estate === '' || strlen($estate) > 80) {
        $errors[] = 'Enter your estate or area (up to 80 characters).';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Choose a password between 8 and 72 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The passwords do not match.';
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
            $statement = $pdo->prepare(
                'INSERT INTO users (full_name, username, email, estate, password_hash, role, phone, status)
                 VALUES (:full_name, :username, :email, :estate, :password_hash, :role, :phone, :status)'
            );
            $statement->execute([
                'full_name' => $fullName,
                'username' => $username,
                'email' => $email,
                'estate' => $estate,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'Resident',
                'phone' => $phone,
                'status' => 'Active',
            ]);
            $success = true;
        } catch (PDOException $exception) {
            error_log('Smart Sweep registration failed: ' . $exception->getMessage());
            if (($exception->errorInfo[1] ?? null) === 1062) {
                $errors[] = 'That username or email address is already registered.';
            } else {
                http_response_code(500);
                $errors[] = 'Registration could not be completed. Check that MySQL is running and the database connection is configured.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration — Smart Sweep</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="login-page">
        <div class="login-box">
            <img class="login-logo" src="img/smart-sweep-logo.png" alt="Smart Sweep - Smart Waste Management">
            <h1><?= $success ? 'Account created' : 'Registration not completed' ?></h1>
            <?php if ($success): ?>
                <p class="sub">Your resident account has been registered. You can now continue to the login page.</p>
                <a class="btn" href="login.html">Go to Log In</a>
            <?php else: ?>
                <div class="demo">
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
                <a href="signup.html">Return to Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
