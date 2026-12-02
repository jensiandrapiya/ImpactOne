<?php
/**
 * Authentication Management and RBAC Middleware
 */

// Check if user is logged in as an Admin
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']);
}

// Check if logged in as an NGO
function is_ngo_logged_in() {
    return isset($_SESSION['ngo_id']);
}

// Check if logged in as a Volunteer or Donor
function is_user_logged_in() {
    return isset($_SESSION['user_id']);
}

// Check specific user role (volunteer / donor)
function get_user_role() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
}

/** Login throttling: lock a known account for 15 minutes after three failures. */
function get_login_lock_message($pdo, $accountType, $email) {
    $stmt = $pdo->prepare('SELECT locked_until FROM login_security WHERE account_type = ? AND email = ?');
    $stmt->execute([$accountType, $email]);
    $security = $stmt->fetch();

    if (!$security || !$security['locked_until']) {
        return null;
    }

    if (strtotime($security['locked_until']) <= time()) {
        $clear = $pdo->prepare('UPDATE login_security SET failed_attempts = 0, locked_until = NULL WHERE account_type = ? AND email = ?');
        $clear->execute([$accountType, $email]);
        return null;
    }

    return 'Too many unsuccessful sign-in attempts. Please try again after ' . date('g:i A', strtotime($security['locked_until'])) . '.';
}

function record_failed_login($pdo, $accountType, $email) {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT failed_attempts FROM login_security WHERE account_type = ? AND email = ? FOR UPDATE');
        $stmt->execute([$accountType, $email]);
        $security = $stmt->fetch();
        $attempts = ($security ? (int)$security['failed_attempts'] : 0) + 1;
        $lockedUntil = $attempts >= 3 ? date('Y-m-d H:i:s', time() + 15 * 60) : null;

        if ($security) {
            $update = $pdo->prepare('UPDATE login_security SET failed_attempts = ?, locked_until = ?, last_failed_at = NOW() WHERE account_type = ? AND email = ?');
            $update->execute([$attempts, $lockedUntil, $accountType, $email]);
        } else {
            $insert = $pdo->prepare('INSERT INTO login_security (account_type, email, failed_attempts, locked_until, last_failed_at) VALUES (?, ?, ?, ?, NOW())');
            $insert->execute([$accountType, $email, $attempts, $lockedUntil]);
        }
        $pdo->commit();
        return $lockedUntil;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Login security update failed: ' . $e->getMessage());
        return null;
    }
}

function clear_failed_logins($pdo, $accountType, $email) {
    $stmt = $pdo->prepare('UPDATE login_security SET failed_attempts = 0, locked_until = NULL WHERE account_type = ? AND email = ?');
    $stmt->execute([$accountType, $email]);
}

// --- RBAC Protection Middleware Functions ---

function require_admin() {
    if (!is_admin_logged_in()) {
        set_flash_message('error', 'Authentication required. Please login as Admin.');
        header("Location: " . BASE_URL . "/login.php?role=admin");
        exit();
    }
}

function require_ngo() {
    if (!is_ngo_logged_in()) {
        set_flash_message('error', 'Authentication required. Please login as NGO.');
        header("Location: " . BASE_URL . "/login.php?role=ngo");
        exit();
    }
}

function require_volunteer() {
    if (!is_user_logged_in() || get_user_role() !== 'volunteer') {
        set_flash_message('error', 'Access Restricted. Please login as Volunteer.');
        header("Location: " . BASE_URL . "/login.php?role=volunteer");
        exit();
    }
}

function require_donor() {
    if (!is_user_logged_in() || get_user_role() !== 'donor') {
        set_flash_message('error', 'Access Restricted. Please login as Donor.');
        header("Location: " . BASE_URL . "/login.php?role=donor");
        exit();
    }
}

// Helper: Get logged-in user profile details from database
function get_logged_in_user_details($pdo) {
    if (is_admin_logged_in()) {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $res = $stmt->fetch();
        if ($res) $res['role'] = 'admin';
        return $res;
    }
    
    if (is_ngo_logged_in()) {
        $stmt = $pdo->prepare("SELECT * FROM ngos WHERE id = ?");
        $stmt->execute([$_SESSION['ngo_id']]);
        $res = $stmt->fetch();
        if ($res) $res['role'] = 'ngo';
        return $res;
    }
    
    if (is_user_logged_in()) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $res = $stmt->fetch();
        return $res;
    }
    
    return null;
}

// Log actions dynamically in activity logs
function log_activity($pdo, $user_id, $user_type, $action, $details = null) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, user_type, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $user_type, $action, $details, $ip]);
    } catch (Exception $e) {
        // Silently fail logging if database is overloaded to prevent app crash
        error_log("Logging failure: " . $e->getMessage());
    }
}
