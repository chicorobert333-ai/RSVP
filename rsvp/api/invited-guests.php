<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Use GET to load the invitation guest names.']);
    exit;
}

try {
    require_once __DIR__ . '/../config/database.php';
    $pdo = connectToDatabase();
    $query = $pdo->query(
        'SELECT guest_name, table_name, seat_number
         FROM invited_guests
         WHERE guest_name IS NOT NULL AND guest_name <> ""
         ORDER BY LOWER(guest_name) ASC, guest_name ASC'
    );
    echo json_encode(['guests' => $query->fetchAll()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log('Invited guest autocomplete error: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'Guest suggestions are temporarily unavailable.']);
}
