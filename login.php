<?php
/**
 * ImpactOne Unified Login Portal
 */
require_once __DIR__ . '/config/app.php';

$error = '';
$activeTab = sanitize_input($_GET['role'] ?? 'user'); // Default: 'user' (Volunteer/Donor)

// Handle login submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Validate CSRF
    if (!verify_csrf_token($csrf_token)) {
        $error = 'CSRF validation failed. Security check rejected request.';
    } elseif (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        // Core login routing based on role selection
        if ($role === 'admin') {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();
            
            $lockMessage = $admin ? get_login_lock_message($pdo, 'admin', $email) : null;
            if ($lockMessage) {
                $error = $lockMessage;
            } elseif ($admin && password_verify($password, $admin['password'])) {
                clear_failed_logins($pdo, 'admin', $email);
                // Clear any other active sessions to avoid role pollution
                session_unset();
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                
                log_activity($pdo, $admin['id'], 'admin', 'Login Successful');
                redirect('admin/dashboard.php');
            } elseif ($admin) {
                $lockedUntil = record_failed_login($pdo, 'admin', $email);
                $error = $lockedUntil
                    ? 'Too many unsuccessful sign-in attempts. Please try again after ' . date('g:i A', strtotime($lockedUntil)) . '.'
                    : 'Invalid email or password.';
            } else {
                $error = 'Invalid email or password.';
            }
        } elseif ($role === 'ngo') {
            $stmt = $pdo->prepare("SELECT * FROM ngos WHERE email = ?");
            $stmt->execute([$email]);
            $ngo = $stmt->fetch();
            
            $lockMessage = $ngo ? get_login_lock_message($pdo, 'ngo', $email) : null;
            if ($lockMessage) {
                $error = $lockMessage;
            } elseif ($ngo && password_verify($password, $ngo['password'])) {
                clear_failed_logins($pdo, 'ngo', $email);
                if ($ngo['verification_status'] === 'rejected') {
                    $error = 'Your registration request has been rejected. Please contact support.';
                } else {
                    session_unset();
                    $_SESSION['ngo_id'] = $ngo['id'];
                    $_SESSION['ngo_name'] = $ngo['org_name'];
                    
                    log_activity($pdo, $ngo['id'], 'ngo', 'Login Successful');
                    redirect('ngo/dashboard.php');
                }
            } elseif ($ngo) {
                $lockedUntil = record_failed_login($pdo, 'ngo', $email);
                $error = $lockedUntil
                    ? 'Too many unsuccessful sign-in attempts. Please try again after ' . date('g:i A', strtotime($lockedUntil)) . '.'
                    : 'Invalid email or password.';
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            // Volunteer or Donor
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            $lockMessage = $user ? get_login_lock_message($pdo, 'user', $email) : null;
            if ($lockMessage) {
                $error = $lockMessage;
            } elseif ($user && password_verify($password, $user['password'])) {
                clear_failed_logins($pdo, 'user', $email);
                if ($user['status'] === 'suspended') {
                    $error = 'Your account is suspended. Please contact admin.';
                } else {
                    session_unset();
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    log_activity($pdo, $user['id'], 'user', 'Login Successful', 'Role: ' . $user['role']);
                    
                    if ($user['role'] === 'donor') {
                        redirect('donor/dashboard.php');
                    } else {
                        redirect('volunteer/dashboard.php');
                    }
                }
            } elseif ($user) {
                $lockedUntil = record_failed_login($pdo, 'user', $email);
                $error = $lockedUntil
                    ? 'Too many unsuccessful sign-in attempts. Please try again after ' . date('g:i A', strtotime($lockedUntil)) . '.'
                    : 'Invalid email or password.';
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
    
    // Set active tab on failure to reload correctly
    $activeTab = $role;
}

$pageTitle = "ImpactOne | Unified Login";
$pageStyles = <<<'CSS'
        body {
            background: radial-gradient(circle at 10% 20%, rgba(78, 54, 41, 0.05) 0%, transparent 50%),
                        radial-gradient(circle at 90% 80%, rgba(185, 122, 87, 0.04) 0%, transparent 50%);
        }
        .login-card {
            background: linear-gradient(145deg, #193026, #0D1C16);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 249, 241, 0.16);
            border-radius: 1.5rem;
            box-shadow: 0 24px 50px -15px rgba(5, 14, 10, 0.48);
            overflow: hidden;
        }
        .login-card .text-brand-navy { color: #FFF9F1 !important; }
        .login-card .text-muted { color: rgba(255, 249, 241, 0.7) !important; }
        .login-card .form-control { background: rgba(255, 255, 255, 0.92); border: 0; color: #2F1F17; }
        .login-card .form-floating > label { color: #70635C; }
        .login-card .bg-light { background: rgba(255, 249, 241, 0.12) !important; }
        .nav-pills-custom .nav-link {
            color: rgba(255, 249, 241, 0.76);
            border-radius: 99px;
            font-weight: 600;
            padding: 0.5rem 1.25rem;
            transition: all var(--transition-speed) ease;
        }
        .nav-pills-custom .nav-link.active {
            background-color: var(--color-navy);
            color: var(--color-white);
            box-shadow: 0 4px 10px rgba(78, 54, 41, 0.2);
        }
        .form-floating input:focus {
            border-color: var(--color-navy) !important;
            box-shadow: 0 0 0 0.25rem rgba(78, 54, 41, 0.1) !important;
        }
        .ngo-3d-scene {
            min-height: 390px;
            display: grid;
            place-items: center;
            position: relative;
            overflow: hidden;
            isolation: isolate;
            border: 1px solid rgba(255, 249, 241, 0.16);
            border-radius: 1.5rem;
            background: radial-gradient(circle at 50% 20%, rgba(246, 193, 143, 0.22), transparent 31%), linear-gradient(145deg, #233B30, #0D1C16);
            box-shadow: 0 24px 50px -15px rgba(5, 14, 10, 0.48);
            perspective: 900px;
        }
        .ngo-3d-scene::before, .ngo-3d-scene::after { content: ''; position: absolute; z-index: 0; border: 1px solid rgba(246, 193, 143, 0.2); border-radius: 50%; }
        .ngo-3d-scene > * { z-index: 1; }
        .ngo-3d-scene::before { width: 300px; height: 300px; transform: rotateX(67deg) rotateZ(-18deg); animation: ngoOrbit 9s linear infinite; }
        .ngo-3d-scene::after { width: 220px; height: 220px; transform: rotateX(67deg) rotateZ(42deg); animation: ngoOrbit 7s linear infinite reverse; }
        .ngo-3d-building { position: relative; display: grid; place-items: center; width: 132px; height: 150px; border-radius: 18px 18px 7px 7px; color: #FFF9F1; background: linear-gradient(135deg, #B97A57, #7A442D); box-shadow: 20px 22px 0 #593522, 0 22px 28px rgba(0, 0, 0, 0.35); transform: rotateX(10deg) rotateY(-17deg); animation: ngoFloat 4s ease-in-out infinite; }
        .ngo-3d-building .bi-building { font-size: 4.25rem; filter: drop-shadow(0 6px 3px rgba(0, 0, 0, 0.2)); }
        .ngo-3d-building .bi-heart-fill { position: absolute; top: -19px; right: -18px; display: grid; place-items: center; width: 45px; height: 45px; border-radius: 50%; font-size: 1.25rem; color: #FFF9F1; background: #BC5434; box-shadow: 8px 10px 0 #71301D; animation: heartBeat 2s ease-in-out infinite; }
        .ngo-3d-tree { position: absolute; bottom: 78px; left: calc(50% - 106px); font-size: 4rem; color: #B97A57; filter: drop-shadow(11px 13px 0 #355443) drop-shadow(0 10px 8px rgba(0, 0, 0, 0.25)); transform: rotateY(18deg); animation: treeSway 4.5s ease-in-out infinite; }
        .ngo-3d-caption { position: absolute; bottom: 34px; margin: 0; color: rgba(255, 249, 241, 0.82); font-size: .9rem; font-weight: 600; letter-spacing: .02em; }
        @keyframes ngoFloat { 0%,100% { transform: translateY(0) rotateX(10deg) rotateY(-17deg); } 50% { transform: translateY(-14px) rotateX(5deg) rotateY(-8deg); } }
        @keyframes ngoOrbit { to { transform: rotateX(67deg) rotateZ(342deg); } }
        @keyframes heartBeat { 50% { transform: scale(1.14) translateY(-3px); } }
        @keyframes treeSway { 50% { transform: rotateY(18deg) rotateZ(4deg); } }
        @media (max-width: 991px) { .ngo-3d-scene { min-height: 270px; margin-bottom: 1.5rem; } .ngo-3d-caption { bottom: 20px; } }
        @media (prefers-reduced-motion: reduce) { .ngo-3d-scene *, .ngo-3d-scene::before, .ngo-3d-scene::after { animation: none !important; } }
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
        .password-toggle-btn:hover { color: #2F1F17; }
        .pwd-checklist {
            background: rgba(0, 0, 0, 0.22);
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            margin-top: 0.5rem;
            border: 1px solid rgba(255, 249, 241, 0.1);
        }
        .pwd-checklist-title {
            font-size: 0.78rem;
            font-weight: 700;
            color: rgba(255, 249, 241, 0.85);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.4rem;
        }
        .pwd-item {
            font-size: 0.78rem;
            color: rgba(255, 249, 241, 0.6);
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            margin-bottom: 0.2rem;
        }
        .pwd-item.valid {
            color: #78e08f;
            font-weight: 600;
        }
        .pwd-item .bi { font-size: 0.85rem; }
CSS;

include 'includes/header.php';
?>

<div class="container py-5 mt-5">
    <div class="row justify-content-center align-items-center g-4">
        <div class="col-lg-4 col-md-8 order-lg-2">
            <aside class="ngo-3d-scene" aria-label="An NGO building, tree, and heart illustration">
                <i class="bi bi-tree-fill ngo-3d-tree" aria-hidden="true"></i>
                <div class="ngo-3d-building" aria-hidden="true"><i class="bi bi-building"></i><i class="bi bi-heart-fill"></i></div>
                <p class="ngo-3d-caption">Secure access for every changemaker</p>
            </aside>
        </div>
        <div class="col-lg-5 col-md-8">
            <div class="login-card p-4 p-md-5 mt-4 auth-card-reveal">
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-brand-navy mb-1 auth-title-reveal" style="font-family: var(--font-heading);">Welcome Back</h2>
                    <p class="text-muted small">One Platform. Infinite Impact.</p>
                </div>

                <?php 
                $flash = get_flash_message();
                if ($flash): 
                ?>
                    <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($flash['text']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Tab Switching System -->
                <ul class="nav nav-pills nav-fill nav-pills-custom bg-light p-1 rounded-pill mb-4" id="loginTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?php echo $activeTab === 'user' ? 'active' : ''; ?>" data-role="user" type="button">Donor/Volunteer</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $activeTab === 'ngo' ? 'active' : ''; ?>" data-role="ngo" type="button">NGO</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $activeTab === 'admin' ? 'active' : ''; ?>" data-role="admin" type="button">Admin</button>
                    </li>
                </ul>

                <!-- Login Form -->
                <form method="POST" action="login.php">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="role" id="loginRole" value="<?php echo htmlspecialchars($activeTab); ?>">

                    <!-- Email Field -->
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="floatingEmail" name="email" placeholder="name@example.com" required>
                        <label for="floatingEmail">Email Address</label>
                    </div>

                    <!-- Password Field with Toggle & Rules -->
                    <div class="mb-3">
                        <div class="form-floating password-group-wrapper">
                            <input type="password" class="form-control" id="floatingPassword" name="password" placeholder="Password" required autocomplete="current-password">
                            <label for="floatingPassword">Password</label>
                            <button type="button" class="password-toggle-btn" id="toggleLoginPassword" title="Toggle Password Visibility" aria-label="Toggle password visibility">
                                <i class="bi bi-eye" id="toggleLoginPasswordIcon"></i>
                            </button>
                        </div>
                        
                        <!-- Password Requirements Checklist -->
                        <div class="pwd-checklist" id="loginPwdChecklist">
                            <div class="pwd-checklist-title"><i class="bi bi-shield-lock me-1"></i> Password Standard</div>
                            <div class="row g-1">
                                <div class="col-6">
                                    <div class="pwd-item" id="chk-len"><i class="bi bi-circle"></i> 8+ Characters</div>
                                    <div class="pwd-item" id="chk-upper"><i class="bi bi-circle"></i> Uppercase (A-Z)</div>
                                    <div class="pwd-item" id="chk-lower"><i class="bi bi-circle"></i> Lowercase (a-z)</div>
                                </div>
                                <div class="col-6">
                                    <div class="pwd-item" id="chk-num"><i class="bi bi-circle"></i> Number (0-9)</div>
                                    <div class="pwd-item" id="chk-sym"><i class="bi bi-circle"></i> Special Symbol (!@#$)</div>
                                    <div class="pwd-item" id="chk-repeat"><i class="bi bi-circle"></i> No 3 repeated characters</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-end mb-3">
                        <a href="forgot-password.php" class="small fw-semibold text-decoration-none" style="color: #F6D8BD;">Forgot Password?</a>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-brand-navy w-100 py-3 rounded-pill fw-bold text-white shadow-sm mb-3">
                        Sign In <i class="bi bi-box-arrow-in-right ms-2"></i>
                    </button>

                    <div class="text-center mt-3">
                        <span class="text-muted small">Don't have an account? </span>
                        <a href="register.php" class="text-brand-green small fw-bold">Sign Up Here</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('#loginTabs button');
    const roleInput = document.getElementById('loginRole');

    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            tabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            roleInput.value = this.getAttribute('data-role');
        });
    });

    // Password visibility toggle
    const toggleBtn = document.getElementById('toggleLoginPassword');
    const passwordInput = document.getElementById('floatingPassword');
    const toggleIcon = document.getElementById('toggleLoginPasswordIcon');

    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', function() {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            toggleIcon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }

    // Dynamic Password Checklist validation
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const val = this.value;
            
            updateRequirement('chk-len', val.length >= 8);
            updateRequirement('chk-upper', /[A-Z]/.test(val));
            updateRequirement('chk-lower', /[a-z]/.test(val));
            updateRequirement('chk-num', /[0-9]/.test(val));
            updateRequirement('chk-sym', /[\W_]/.test(val));
            updateRequirement('chk-repeat', !/(.)\1\1/.test(val));
        });
    }

    function updateRequirement(elementId, isValid) {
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

<?php include 'includes/footer.php'; ?>
