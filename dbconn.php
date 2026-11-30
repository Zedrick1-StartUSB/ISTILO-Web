<?php
declare(strict_types=1);

/*
 * Configure ISTILO_DB_HOST, ISTILO_DB_NAME, ISTILO_DB_USER and
 * ISTILO_DB_PASSWORD in the hosting control panel where possible.
 * The local fallback keeps the existing XAMPP setup working.
 */
$isLocal = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true);
$hostname = getenv('ISTILO_DB_HOST') ?: 'localhost';
$username = getenv('ISTILO_DB_USER') ?: ($isLocal ? 'root' : '');
$password = getenv('ISTILO_DB_PASSWORD') ?: '';
$dbname = getenv('ISTILO_DB_NAME') ?: ($isLocal ? 'istilo_system' : '');

if ($username === '' || $dbname === '') {
    error_log('ISTILO database configuration is missing. Set ISTILO_DB_HOST, ISTILO_DB_NAME, ISTILO_DB_USER and ISTILO_DB_PASSWORD.');
    http_response_code(500);
    exit('Database configuration is missing. Please contact the site administrator.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($hostname, $username, $password, $dbname);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    error_log('ISTILO database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The database is temporarily unavailable. Please contact the site administrator.');
}
