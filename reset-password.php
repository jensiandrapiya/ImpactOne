<?php
/** Local password reset completion page. */
require_once __DIR__ . '/config/app.php';

$email = trim($_GET['email'] ?? $_POST['email'] ?? '');
$role = $_GET['role'] ?? $_POST['role'] ?? 'user';
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $pwdCheck = validate_password_complexity($password);
    
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Please request a new reset link.';
    } elseif (!$pwdCheck['valid']) {
        $error = $pwdCheck['error'];
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $check = $pdo->prepare("SELECT id FROM password_resets WHERE email = ? AND token = ? AND expires_at > NOW()");
            $check->execute([$email, $token]);
            if (!$check->fetch()) {
                $error = 'This reset link is invalid or has expired. Please request a new one.';
            } else {
                $table = $role === 'admin' ? 'admins' : ($role === 'ngo' ? 'ngos' : 'users');
                $account = $pdo->prepare("SELECT password FROM {$table} WHERE email = ?");
                $account->execute([$email]);
                $currentAccount = $account->fetch();
                if (!$currentAccount) {
                    $error = 'Account not found. Please request a new reset link with the correct account type.';
                } elseif (password_verify($password, $currentAccount['password'])) {
                    $error = 'Your new password must be different from your current password.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                    $update = $pdo->prepare("UPDATE {$table} SET password = ? WHERE email = ?");
                    $update->execute([$passwordHash, $email]);
                    $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
                    clear_failed_logins($pdo, $role === 'admin' ? 'admin' : ($role === 'ngo' ? 'ngo' : 'user'), $email);
                    $success = 'Password updated successfully. You can now sign in.';
                }
            }
        } catch (Exception $e) {
            error_log('Password reset error: ' . $e->getMessage());
            $error = 'Unable to reset the password right now.';
        }
    }
}

$pageTitle = 'ImpactOne | Set New Password';
$pageStyles = <<<'CSS'
        .password-group-wrapper { position: relative; }
        .password-toggle-btn {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 10;
            background: none;
            border: none;
            color: #70635C;
            cursor: pointer;
            padding: 5px;
            font-size: 1.1rem;
        }
        .pwd-checklist {
            background: rgba(0, 0, 0, 0.05);
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            margin-top: 0.5rem;
            border: 1px solid rgba(0, 0, 0, 0.08);
        }
        .pwd-checklist-title {
            font-size: 0.78rem;
            font-weight: 700;
            color: #2F1F17;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.4rem;
        }
        .pwd-item {
            font-size: 0.78rem;
            color: #70635C;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            margin-bottom: 0.2rem;
        }
        .pwd-item.valid {
            color: #2e7d32;
            font-weight: 600;
        }
        .pwd-item .bi { font-size: 0.85rem; }
CSS;

include __DIR__ . '/includes/header.php';
?>
<div class="container py-5 mt-5"><div class="row justify-content-center"><div class="col-lg-5 col-md-8">
    <div class="card-custom p-4 p-md-5 mt-4">
        <h2 class="fw-bold text-center mb-2">Set New Password</h2>
        <p class="text-muted small text-center mb-4">Create a new password for <?php echo htmlspecialchars($email); ?></p>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><a href="login.php" class="btn btn-primary w-100">Go to Sign In</a><?php else: ?>
        <form method="post">
            <?php csrf_field(); ?>
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>"><input type="hidden" name="role" value="<?php echo htmlspecialchars($role); ?>"><input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            
            <div class="mb-3">
                <label class="form-label">New Password</label>
                <div class="password-group-wrapper">
                    <input type="password" name="password" id="resetPassword" class="form-control" required autocomplete="new-password">
                    <button type="button" class="password-toggle-btn" id="toggleResetPwd" aria-label="Toggle password visibility">
                        <i class="bi bi-eye" id="toggleResetIcon"></i>
                    </button>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Confirm New Password</label>
                <div class="password-group-wrapper">
                    <input type="password" name="confirm_password" id="resetConfirmPassword" class="form-control" required autocomplete="new-password">
                    <button type="button" class="password-toggle-btn" id="toggleConfirmPwd" aria-label="Toggle password visibility">
                        <i class="bi bi-eye" id="toggleConfirmIcon"></i>
                    </button>
                </div>
            </div>

            <!-- Password Requirements Checklist -->
            <div class="pwd-checklist mb-4" id="resetPwdChecklist">
                <div class="pwd-checklist-title"><i class="bi bi-shield-lock me-1"></i> Password Standard</div>
                <div class="row g-1">
                    <div class="col-6">
                        <div class="pwd-item" id="reset-chk-len"><i class="bi bi-circle"></i> 8+ Characters</div>
                        <div class="pwd-item" id="reset-chk-upper"><i class="bi bi-circle"></i> Uppercase (A-Z)</div>
                        <div class="pwd-item" id="reset-chk-lower"><i class="bi bi-circle"></i> Lowercase (a-z)</div>
                    </div>
                    <div class="col-6">
                        <div class="pwd-item" id="reset-chk-num"><i class="bi bi-circle"></i> Number (0-9)</div>
                        <div class="pwd-item" id="reset-chk-sym"><i class="bi bi-circle"></i> Special Symbol (!@#$)</div>
                        <div class="pwd-item" id="reset-chk-repeat"><i class="bi bi-circle"></i> No 3 repeated characters</div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold">Update Password</button>
        </form><?php endif; ?>
    </div>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function setupToggle(btnId, inputId, iconId) {
        const btn = document.getElementById(btnId);
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!btn || !input || !icon) return;
        btn.addEventListener('click', function() {
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }

    setupToggle('toggleResetPwd', 'resetPassword', 'toggleResetIcon');
    setupToggle('toggleConfirmPwd', 'resetConfirmPassword', 'toggleConfirmIcon');

    const resetPwdInput = document.getElementById('resetPassword');
    if (resetPwdInput) {
        resetPwdInput.addEventListener('input', function() {
            const val = this.value;
            updateItem('reset-chk-len', val.length >= 8);
            updateItem('reset-chk-upper', /[A-Z]/.test(val));
            updateItem('reset-chk-lower', /[a-z]/.test(val));
            updateItem('reset-chk-num', /[0-9]/.test(val));
            updateItem('reset-chk-sym', /[\W_]/.test(val));
            updateItem('reset-chk-repeat', !/(.)\1\1/.test(val));
        });
    }

    function updateItem(elementId, isValid) {
        const el = document.getElementById(elementId);
        if (!el) return;
        const icon = el.querySelector('.bi');
        if (isValid) {
            el.classList.add('valid');
            icon.className = 'bi bi-check-circle-fill';
        } else {
            el.classList.remove('valid');
            icon.className = 'bi bi-circle';
        }
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
