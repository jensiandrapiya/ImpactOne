<?php
/**
 * ImpactOne — Forgot Password (forgot-password.php)
 * Simulates password reset request token generation.
 */
require_once __DIR__ . '/config/app.php';

$error = '';
$success = '';
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf_token($csrf)) {
        $error = 'Security check failed. Please reload and try again.';
    } elseif (empty($email)) {
        $error = 'Please enter your registered email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Check if user exists
            $userExists = false;
            if ($role === 'admin') {
                $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
                $stmt->execute([$email]);
                $userExists = (bool)$stmt->fetch();
            } elseif ($role === 'ngo') {
                $stmt = $pdo->prepare("SELECT id FROM ngos WHERE email = ?");
                $stmt->execute([$email]);
                $userExists = (bool)$stmt->fetch();
            } else {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $userExists = (bool)$stmt->fetch();
            }
            
            if ($userExists) {
                $token = bin2hex(random_bytes(32));
                $otp = (string) random_int(100000, 999999);
                $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
                $reset = $pdo->prepare("INSERT INTO password_resets (email, token, otp, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))");
                $reset->execute([$email, $token, $otp]);
                $resetLink = 'reset-password.php?email=' . rawurlencode($email) . '&role=' . rawurlencode($role) . '&token=' . rawurlencode($token);
                $success = 'Your password reset request is ready. Use the button below to set a new password.';
            } else {
                // Keep this message neutral to avoid revealing whether an account exists.
                $success = 'If this email is registered, a password reset request is ready.';
            }
        } catch (Exception $e) {
            // Silently log
            error_log("Forgot password DB check failed: " . $e->getMessage());
        }
    }
}

$pageTitle = 'ImpactOne | Forgot Password';
$pageStyles = <<<'CSS'
        body {
            background: radial-gradient(circle at 10% 20%, rgba(78, 54, 41, 0.05) 0%, transparent 50%),
                        radial-gradient(circle at 90% 80%, rgba(185, 122, 87, 0.04) 0%, transparent 50%);
        }
        .forgot-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 1.5rem;
            box-shadow: 0 20px 40px -15px rgba(78, 54, 41, 0.08);
            overflow: hidden;
        }
        .form-floating input:focus {
            border-color: var(--color-navy) !important;
            box-shadow: 0 0 0 0.25rem rgba(78, 54, 41, 0.1) !important;
        }
CSS;

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5 mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-8">
            <div class="forgot-card p-4 p-md-5 mt-4">
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-brand-navy mb-1" style="color: #4E3629;">Reset Password</h2>
                    <p class="text-muted small">Enter your email to receive recovery link</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-4 py-2 px-3 border-0 small mb-3"><?php echo htmlspecialchars($error); ?></div>
                <?php elseif ($success): ?>
                    <div class="alert alert-success rounded-4 py-2 px-3 border-0 small mb-3"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php if ($resetLink): ?>
                    <a href="<?php echo htmlspecialchars($resetLink); ?>" class="btn btn-success w-100 py-2 rounded-pill fw-bold mb-3">Set New Password</a>
                <?php endif; ?>

                <form method="POST" action="forgot-password.php">
                    <?php csrf_field(); ?>
                    
                    <!-- Role Selector -->
                    <div class="mb-4">
                        <label for="role" class="form-label small fw-semibold text-muted">Account Type</label>
                        <select class="form-select bg-light border-0 py-2.5 rounded-3 shadow-none" id="role" name="role">
                            <option value="user">Volunteer / Donor</option>
                            <option value="ngo">NGO Representative</option>
                            <option value="admin">System Admin</option>
                        </select>
                    </div>

                    <!-- Email Field -->
                    <div class="form-floating mb-4">
                        <input type="email" class="form-control border-0 bg-light rounded-3 shadow-none" id="floatingEmail" name="email" placeholder="name@example.com" required>
                        <label for="floatingEmail">Email Address</label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-brand-navy w-100 py-3 rounded-pill fw-bold text-white shadow-sm mb-3" style="background-color: #4E3629; border: none;">
                        Send Recovery Link <i class="bi bi-envelope-check ms-2"></i>
                    </button>

                    <div class="text-center mt-3">
                        <a href="login.php" class="text-brand-green small fw-bold text-decoration-none" style="color: #B97A57;">Back to Sign In</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
