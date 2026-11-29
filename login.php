<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$respond = static function (int $status, array $body): never {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $respond(405, ['error' => 'Submit the login form to continue.']);
}

$email = isset($_POST['email']) && is_string($_POST['email'])
    ? strtolower(trim($_POST['email']))
    : '';
$password = isset($_POST['password']) && is_string($_POST['password'])
    ? $_POST['password']
    : '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || $password === '' || strlen($password) > 72) {
    $respond(400, ['error' => 'Enter a valid email address and password.']);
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
        'SELECT full_name, email, password_hash, role
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $statement->execute(['email' => $email]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Smart Sweep login failed: ' . $exception->getMessage());
    $respond(500, ['error' => 'Login is unavailable. Check that MySQL is running and the database connection is configured.']);
}

if (!$user || !is_string($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
    $respond(401, ['error' => 'Email or password is incorrect.']);
}

$rolePages = [
    'Administrator' => 'admin.html',
    'Dispatcher' => 'dispatcher.html',
    'Collection Driver' => 'routes.html',
    'Accountant' => 'reports.html',
    'Resident' => 'dashboard.html',
];
$role = $user['role'];

if (!is_string($role) || !isset($rolePages[$role])) {
    error_log('Smart Sweep login rejected a user with an unsupported role.');
    $respond(403, ['error' => 'This account does not have access to the application.']);
}

$respond(200, [
    'name' => $user['full_name'],
    'email' => $user['email'],
    'role' => $role,
    'page' => $rolePages[$role],
]);
