<?php
// Database connection settings for XAMPP (MySQL / MariaDB).
// Default XAMPP: user root, empty password.
$DB_HOST = '127.0.0.1';
$DB_NAME = 'smart_course_planner';
$DB_USER = 'root';
$DB_PASS = '';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Start MySQL in XAMPP and import database/schema.sql and database/seed.sql. '
        . htmlspecialchars($e->getMessage()));
}
