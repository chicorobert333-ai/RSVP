<?php
declare(strict_types=1);

function connectToDatabase(): PDO
{
    $dbHost = getenv('DB_HOST') ?: '127.0.0.1';
    $dbPort = filter_var(getenv('DB_PORT') ?: '3306', FILTER_VALIDATE_INT);
    $dbName = getenv('DB_NAME') ?: 'princess_mark_rsvp';
    $dbUser = getenv('DB_USER') ?: '';
    $dbPassword = getenv('DB_PASSWORD') ?: '';
    if ($dbUser === '') {
        throw new RuntimeException('DB_USER is not set.');
    }
    if ($dbPort === false || $dbPort < 1 || $dbPort > 65535) {
        throw new RuntimeException('DB_PORT must be a valid TCP port.');
    }

    return new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}
