<?php
// shared database connection
require __DIR__ . '/dbConfig.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = mysqli_connect(
    $dbHost,
    $dbUser,
    $dbPassword,
    $dbName,
    $dbPort
);

// support Unicode text
mysqli_set_charset($conn, 'utf8mb4');
