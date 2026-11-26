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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $pdo = connectDatabase();
        $reviews = $pdo->query(
            'SELECT resident_name AS resident, estate, rating, message, review_date AS date
             FROM reviews ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $summary = $pdo->query(
            'SELECT COUNT(*) AS total, COALESCE(AVG(rating), 0) AS average FROM reviews'
        )->fetch(PDO::FETCH_ASSOC);

        respond(200, [
            'success' => true,
            'reviews' => $reviews,
            'total' => (int)$summary['total'],
            'average' => round((float)$summary['average'], 1),
        ]);
    } catch (PDOException $exception) {
        error_log('Smart Sweep reviews could not be loaded: ' . $exception->getMessage());
        respond(503, [
            'success' => false,
            'message' => 'Reviews are unavailable. Start MySQL in XAMPP and make sure the Smart Sweep database is installed.',
        ]);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    respond(405, ['success' => false, 'message' => 'Use GET to list reviews or POST to submit one.']);
}

try {
    $input = json_decode((string)file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    respond(400, ['success' => false, 'message' => 'The review must be valid JSON.']);
}

if (!is_array($input)) {
    respond(400, ['success' => false, 'message' => 'The review request is invalid.']);
}

$residentName = isset($input['resident_name']) && is_string($input['resident_name'])
    ? trim($input['resident_name'])
    : '';
$estate = isset($input['estate']) && is_string($input['estate'])
    ? trim($input['estate'])
    : '';
$message = isset($input['message']) && is_string($input['message'])
    ? trim($input['message'])
    : '';
$rating = filter_var($input['rating'] ?? null, FILTER_VALIDATE_INT);

if ($residentName === '' || strlen($residentName) > 60) {
    respond(400, ['success' => false, 'message' => 'Enter your name (up to 60 characters).']);
}
if ($estate === '' || strlen($estate) > 60) {
    respond(400, ['success' => false, 'message' => 'Enter your estate (up to 60 characters).']);
}
if ($rating === false || $rating < 1 || $rating > 5) {
    respond(400, ['success' => false, 'message' => 'Choose a rating from 1 to 5.']);
}
if ($message === '' || strlen($message) > 4000) {
    respond(400, ['success' => false, 'message' => 'Enter a review (up to 4,000 characters).']);
}

try {
    $pdo = connectDatabase();
    $statement = $pdo->prepare(
        'INSERT INTO reviews (resident_name, estate, rating, message, review_date)
         VALUES (:resident_name, :estate, :rating, :message, :review_date)'
    );
    $statement->execute([
        'resident_name' => $residentName,
        'estate' => $estate,
        'rating' => $rating,
        'message' => $message,
        'review_date' => date('j M Y'),
    ]);

    respond(201, ['success' => true, 'message' => 'Thank you — your review has been saved.']);
} catch (PDOException $exception) {
    error_log('Smart Sweep review submission failed: ' . $exception->getMessage());
    respond(503, [
        'success' => false,
        'message' => 'Your review could not be saved. Check that MySQL is running in XAMPP and try again.',
    ]);
}
