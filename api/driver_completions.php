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

function validEmail(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }

    $email = strtolower(trim($value));
    return filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254
        ? $email
        : null;
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    respond(405, ['success' => false, 'message' => 'Use GET to view messages or POST to report a completed task.']);
}

if ($method === 'GET') {
    $email = validEmail($_GET['email'] ?? null);
    if ($email === null) {
        respond(400, ['success' => false, 'message' => 'A valid account email is required.']);
    }
    $input = ['email' => $email];
} else {
    try {
        $input = json_decode((string)file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        respond(400, ['success' => false, 'message' => 'The completion message must be valid JSON.']);
    }

    if (!is_array($input)) {
        respond(400, ['success' => false, 'message' => 'The completion request is invalid.']);
    }

    $input['email'] = validEmail($input['email'] ?? null);
    if ($input['email'] === null) {
        respond(400, ['success' => false, 'message' => 'A valid account email is required.']);
    }
}

try {
    $pdo = connectDatabase();
    $userStatement = $pdo->prepare(
        'SELECT full_name, email, role FROM users WHERE email = :email LIMIT 1'
    );
    $userStatement->execute(['email' => $input['email']]);
    $user = $userStatement->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        respond(403, ['success' => false, 'message' => 'This account cannot access completion messages.']);
    }

    if ($method === 'GET') {
        if ($user['role'] === 'Dispatcher') {
            $messages = $pdo->query(
                'SELECT driver_name, route_code, message, created_at
                 FROM driver_completion_messages
                 ORDER BY created_at DESC, id DESC
                 LIMIT 100'
            )->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($user['role'] === 'Collection Driver') {
            $messageStatement = $pdo->prepare(
                'SELECT driver_name, route_code, message, created_at
                 FROM driver_completion_messages
                 WHERE driver_email = :email
                 ORDER BY created_at DESC, id DESC
                 LIMIT 100'
            );
            $messageStatement->execute(['email' => $user['email']]);
            $messages = $messageStatement->fetchAll(PDO::FETCH_ASSOC);
        } else {
            respond(403, ['success' => false, 'message' => 'Only drivers and dispatchers can view completion messages.']);
        }

        respond(200, ['success' => true, 'messages' => $messages]);
    }

    if ($user['role'] !== 'Collection Driver') {
        respond(403, ['success' => false, 'message' => 'Only collection drivers can report completed tasks.']);
    }

    $routeCode = isset($input['route_code']) && is_string($input['route_code'])
        ? strtoupper(trim($input['route_code']))
        : '';
    if (!preg_match('/^R-[A-Z0-9]{2,6}$/', $routeCode)) {
        respond(400, ['success' => false, 'message' => 'Choose a valid route.']);
    }

    $routeStatement = $pdo->prepare(
        'SELECT name FROM routes WHERE route_code = :route_code LIMIT 1'
    );
    $routeStatement->execute(['route_code' => $routeCode]);
    $route = $routeStatement->fetch(PDO::FETCH_ASSOC);
    if (!$route) {
        respond(404, ['success' => false, 'message' => 'That route could not be found.']);
    }

    $message = sprintf('Task completed: %s - %s.', $routeCode, $route['name']);
    $insert = $pdo->prepare(
        'INSERT INTO driver_completion_messages (route_code, driver_email, driver_name, message)
         VALUES (:route_code, :driver_email, :driver_name, :message)'
    );
    $insert->execute([
        'route_code' => $routeCode,
        'driver_email' => $user['email'],
        'driver_name' => $user['full_name'],
        'message' => $message,
    ]);

    respond(201, ['success' => true, 'message' => $message]);
} catch (PDOException $exception) {
    error_log('Smart Sweep driver completion message failed: ' . $exception->getMessage());
    respond(503, [
        'success' => false,
        'message' => 'Completion messages are unavailable. Check that MySQL is running and try again.',
    ]);
}
