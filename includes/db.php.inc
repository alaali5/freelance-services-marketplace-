<?php
declare(strict_types=1);
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'web1221192_db');
define('DB_USER', 'web1221192_dbuser');
define('DB_PASS', 'GKq4Sd9$Ez');
define('DB_CHARSET', 'utf8mb4');
try {
    $dsn = "mysql:host=" . DB_HOST .
           ";port=" . DB_PORT .
           ";dbname=" . DB_NAME .
           ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log("Database Connection Error: " . $e->getMessage());
    die("Database connection failed.");
}
