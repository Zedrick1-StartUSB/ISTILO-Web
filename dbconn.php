<?php
declare(strict_types=1);

$isLocal = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true);
// $hostname = "localhost";
// $username = "u778979584_istilo_system";
// $password = "Iu/ptM^3";
// $dbname = "u778979584_istilo_sytem";

$hostname = "localhost";
$username = "root";
$password = "";
$dbname = "istilo_system";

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
