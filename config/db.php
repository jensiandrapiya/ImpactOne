<?php
/**
 * Database Connection Setup (PDO Wrapper)
 * Using default XAMPP MySQL configuration (host: localhost, user: root, password: "")
 */

define('DB_HOST', 'localhost:3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'impactone_db');

try {
    // Construct PDO Connection with correct parameters
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on SQL errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Fetch associative arrays by default
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Use native prepared statements
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Show a clean error page rather than exposing connection details in production
    error_log("Database Connection Failure: " . $e->getMessage());
    die("<div style='font-family: sans-serif; text-align: center; margin-top: 10%; padding: 20px; border: 1px solid #ffccd5; background: #fff5f5; border-radius: 8px; max-width: 500px; margin-left: auto; margin-right: auto;'>
        <h2 style='color: #d9534f;'>System Offline</h2>
        <p style='color: #666;'>We are experiencing database connectivity issues. Please try again shortly.</p>
    </div>");
}
