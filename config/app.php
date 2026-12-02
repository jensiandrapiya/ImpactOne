<?php
/**
 * Global Application Configuration File
 * Handles session parameters, base directories, and helper utilities.
 */

// Start session securely if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Enable session HTTPOnly cookies to block XSS session hijacking
    ini_set('session.cookie_httponly', 1);
    
    // Enable secure cookies if accessing via HTTPS
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    
    session_start();
}

// Global Path Configurations
define('APP_NAME', 'ImpactOne');
define('APP_TAGLINE', 'One Platform. Infinite Impact.');
// Demo UPI recipient for donor payment instructions. This is not a gateway key.
define('UPI_ID', 'impactone@upi');

// Determine dynamic base URLs
$docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
$configDir = str_replace('\\', '/', __DIR__);
$projectPath = str_ireplace($docRoot, '', dirname($configDir));
$baseUrl = '/' . ltrim($projectPath, '/');
define('BASE_URL', $baseUrl === '/' ? '' : rtrim($baseUrl, '/'));

// Autoload function mapping directories
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/impact.php';

// Safe Idempotent Database Schema Update
try {
    // 1. Add amount_used to campaigns table
    $stmt = $pdo->query("SHOW COLUMNS FROM campaigns LIKE 'amount_used'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE campaigns ADD COLUMN amount_used DECIMAL(12,2) DEFAULT 0.00");
    }
    
    // 2. Add impact_score to volunteers table
    $stmt = $pdo->query("SHOW COLUMNS FROM volunteers LIKE 'impact_score'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE volunteers ADD COLUMN impact_score INT DEFAULT 0");
    }
    
    // 3. Add impact_level to volunteers table
    $stmt = $pdo->query("SHOW COLUMNS FROM volunteers LIKE 'impact_level'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE volunteers ADD COLUMN impact_level VARCHAR(50) DEFAULT 'Beginner'");
    }

    // 4. Create volunteer_impact_timeline table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS volunteer_impact_timeline (
        id INT AUTO_INCREMENT PRIMARY KEY,
        volunteer_id INT NOT NULL,
        activity_type ENUM('event_completed', 'achievement_unlocked', 'certificate_earned', 'level_upgraded') NOT NULL,
        activity_name VARCHAR(255) NOT NULL,
        category VARCHAR(100) DEFAULT NULL,
        hours DECIMAL(5,2) DEFAULT NULL,
        extra_info VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (volunteer_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS volunteer_badges (
        id INT AUTO_INCREMENT PRIMARY KEY, volunteer_id INT NOT NULL, badge_key VARCHAR(50) NOT NULL,
        awarded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_volunteer_badge (volunteer_id, badge_key),
        FOREIGN KEY (volunteer_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $impactColumn = $pdo->query("SHOW COLUMNS FROM ngos LIKE 'impact_score'")->fetch();
    if ($impactColumn && stripos((string) $impactColumn['Type'], 'decimal(5,2)') === false) {
        $pdo->exec("ALTER TABLE ngos MODIFY impact_score DECIMAL(5,2) NOT NULL DEFAULT 0.00");
    }

    // 5. Store short-lived login lockouts separately from account data.
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_security (
        account_type ENUM('admin', 'ngo', 'user') NOT NULL,
        email VARCHAR(150) NOT NULL,
        failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        locked_until DATETIME DEFAULT NULL,
        last_failed_at DATETIME DEFAULT NULL,
        PRIMARY KEY (account_type, email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {
    error_log("Dynamic Schema Migration Check Failure: " . $e->getMessage());
}

// Helper: Redirect utility
function redirect($path) {
    header("Location: " . BASE_URL . '/' . ltrim($path, '/'));
    exit();
}

// Helper: Alert/Toast flash message helper
function set_flash_message($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success', 'error', 'info', 'warning'
        'text' => $message
    ];
}

function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $msg;
    }
    return null;
}
