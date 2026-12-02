<?php
/**
 * Global Security & Sanitization Helpers
 * Features: XSS filters, CSRF protection, file upload validation.
 */

// Generate a secure CSRF token and store it in session
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify incoming CSRF token matching the session token
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Input cleaning wrapper for XSS protection
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Output unescaped/rich-text safely using whitelist tags if needed (otherwise fallback to full escape)
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Safe CSRF form field injection
function csrf_field() {
    $token = generate_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

// File Upload Validator
// Verifies size, extensions, and authenticates real MIME type
function validate_file_upload($file, $allowed_extensions = ['jpg', 'jpeg', 'png'], $max_size = 3145728) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['valid' => false, 'error' => 'File upload error occurred or no file selected.'];
    }
    
    // Validate size limit (default 3MB)
    if ($file['size'] > $max_size) {
        return ['valid' => false, 'error' => 'File exceeds maximum size limits (3MB).'];
    }
    
    // Validate file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed_extensions)) {
        return ['valid' => false, 'error' => 'Invalid file extension. Only ' . implode(', ', $allowed_extensions) . ' are permitted.'];
    }
    
    // Validate actual file MIME-type (prevents extension spoofing)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowed_mimes = [
        'jpg' => 'image/jpeg',
        'jpeg'=> 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    
    $expected_mime = isset($allowed_mimes[$extension]) ? $allowed_mimes[$extension] : null;
    if ($expected_mime !== $mime) {
        return ['valid' => false, 'error' => 'File signature verification failed. Image file is corrupted or spoofed.'];
    }
    
    return ['valid' => true, 'extension' => $extension];
}

/** Move a previously validated upload into a project-relative uploads directory. */
function upload_file($file, $directory) {
    $directory = trim(str_replace('\\', '/', $directory), '/');
    if ($directory === '' || preg_match('#(^|/)\.\.?(/|$)#', $directory)) {
        throw new InvalidArgumentException('Invalid upload directory.');
    }

    $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if ($extension === '') {
        throw new RuntimeException('Uploaded file has no extension.');
    }

    $relativePath = $directory . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
    $targetDirectory = dirname(__DIR__) . '/' . $directory;
    if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0755, true) && !is_dir($targetDirectory)) {
        throw new RuntimeException('Unable to create upload directory.');
    }

    if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__) . '/' . $relativePath)) {
        throw new RuntimeException('Unable to save uploaded file.');
    }

    return $relativePath;
}

/** Turn a stored project-relative upload path into a URL that works from any page. */
function upload_url($path) {
    $path = trim((string) $path);
    if ($path === '' || preg_match('#^(?:https?:)?//#i', $path) || str_starts_with($path, 'data:') || str_starts_with($path, '/')) {
        return $path;
    }

    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * Validates password complexity requirements:
 * - Minimum 8 characters
 * - At least one uppercase letter (A-Z)
 * - At least one lowercase letter (a-z)
 * - At least one digit (0-9)
 * - At least one special symbol/character (!@#$%^&* etc.)
 * - No character repeated three or more times in a row
 */
function validate_password_complexity($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'at least 8 characters';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'at least one uppercase letter (A-Z)';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'at least one lowercase letter (a-z)';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'at least one number (0-9)';
    }
    if (!preg_match('/[\W_]/', $password)) {
        $errors[] = 'at least one special symbol (!@#$%^&* etc.)';
    }
    if (preg_match('/(.)\1\1/', $password)) {
        $errors[] = 'no character repeated three or more times in a row';
    }
    
    if (!empty($errors)) {
        return [
            'valid' => false,
            'error' => 'Password must contain ' . implode(', ', $errors) . '.',
            'missing' => $errors
        ];
    }
    
    return ['valid' => true, 'error' => ''];
}
