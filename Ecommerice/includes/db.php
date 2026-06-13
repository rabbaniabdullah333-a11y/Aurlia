<?php
/* PDO MySQL Database Connector */

$host = 'localhost';
$db   = 'luxury_store';
$user = 'root';
$pass = ''; // Default XAMPP MySQL password is empty
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // If the database connection fails during development, display a helpful suggestion
    die("Database connection failed. Please ensure XAMPP MySQL is active, a database named 'luxury_store' exists, and database.sql has been imported.<br>Error details: " . htmlspecialchars($e->getMessage()));
}

// Global PKR Currency formatting helper
if (!function_exists('formatPrice')) {
    function formatPrice($amount, $showCode = false) {
        return ($showCode ? 'PKR ' : 'Rs ') . number_format((float)$amount);
    }
}
?>
