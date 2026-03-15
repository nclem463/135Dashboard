<?php
$db_host = 'localhost';
$db_name = 'analytics';
$db_user = 'collector';
$db_pass = 'Fuzzybell1e$';

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Database connection failed.");
}