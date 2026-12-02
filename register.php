<?php
/**
 * ImpactOne Unified Registration Portal
 */
require_once __DIR__ . '/config/app.php';

$error = '';
$success = '';
$activeTab = sanitize_input($_GET['role'] ?? 'user'); // Default: 'user' (Volunteer/Donor)

// Initialize variables for form preservation
$name = '';
$email = '';
$sub_role = 'volunteer';
$org_name = '';
$reg_number = '';
$city = 'Noida';
$contact_phone = '';
$address = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? 'user';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Validate CSRF
    if (!verify_csrf_token($csrf_token)) {
        $error = 'CSRF validation failed.';
    } else {
        if ($role === 'user') {
            // Register Volunteer or Donor
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            $sub_role = $_POST['sub_role'] ?? 'volunteer'; // 'volunteer' or 'donor'
            
            if (empty($name) || empty($email) || empty($password)) {
                $error = 'Please fill out all required fields.';
            } elseif ($password !== $confirm_password) {
                $error = 'Passwords do not match.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                $pwdCheck = validate_password_complexity($password);
                if (!$pwdCheck['valid']) {
                    $error = $pwdCheck['error'];
                } else {
                    try {
                        // Check if email already exists in users or ngos
                        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? UNION SELECT id FROM ngos WHERE email = ?");
                        $stmt->execute([$email, $email]);
                        if ($stmt->fetch()) {
                            $error = 'An account with this email address already exists.';
                        } else {
                            // Start Transaction
                            $pdo->beginTransaction();
                            
                            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$name, $email, $hashed_password, $sub_role]);
                            $user_id = $pdo->lastInsertId();
                            
                            if ($sub_role === 'volunteer') {
                                $stmt = $pdo->prepare("INSERT INTO volunteers (user_id) VALUES (?)");
                                $stmt->execute([$user_id]);
                            } else {
                                $stmt = $pdo->prepare("INSERT INTO donors (user_id) VALUES (?)");
                                $stmt->execute([$user_id]);
                            }
                            
                            $pdo->commit();
                            log_activity($pdo, $user_id, 'user', 'Account Registered', 'Role: ' . $sub_role);
                            
                            set_flash_message('success', 'Registration successful! You can now log in.');
                            redirect('login.php?role=user');
                        }
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
            }
        } elseif ($role === 'ngo') {
            // Register NGO
            $org_name = trim($_POST['org_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            $reg_number = trim($_POST['reg_number'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $contact_phone = trim($_POST['contact_phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $description = trim($_POST['description'] ?? '');
            
            if (empty($org_name) || empty($email) || empty($password) || empty($reg_number) || empty($city) || empty($contact_phone) || empty($address)) {
                $error = 'Please fill out all fields.';
            } elseif ($password !== $confirm_password) {
                $error = 'Passwords do not match.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                $pwdCheck = validate_password_complexity($password);
                if (!$pwdCheck['valid']) {
                    $error = $pwdCheck['error'];
                } else {
                    try {
                        // Check if email already exists
                        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? UNION SELECT id FROM ngos WHERE email = ?");
                        $stmt->execute([$email, $email]);
                        if ($stmt->fetch()) {
                            $error = 'An account with this email address already exists.';
                        } else {
                            $stmt = $pdo->prepare("SELECT id FROM ngos WHERE reg_number = ? OR LOWER(org_name) = LOWER(?)");
                            $stmt->execute([$reg_number, $org_name]);
                            $existingNgo = $stmt->fetch();
                            if ($existingNgo) {
                                $error = 'An organisation with this Registration Number or name already exists.';
                            } else {
                                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                                $stmt = $pdo->prepare("INSERT INTO ngos (org_name, email, password, reg_number, city, contact_phone, address, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                                $stmt->execute([$org_name, $email, $hashed_password, $reg_number, $city, $contact_phone, $address, $description]);
                                
                                set_flash_message('success', 'Registration submitted successfully! Please wait for system admin verification before logging in.');
                                redirect('login.php?role=ngo');
                            }
                        }
                    } catch (Exception $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
            }
        }
    }
    
    $activeTab = $role;

}

$pageTitle = "ImpactOne | Unified Registration";
$pageStyles = <<<'CSS'
        body {
            background: radial-gradient(circle at 10% 20%, rgba(78, 54, 41, 0.05) 0%, transparent 50%),
                        radial-gradient(circle at 90% 80%, rgba(185, 122, 87, 0.04) 0%, transparent 50%);
        }
        .register-card {
            background: linear-gradient(145deg, #193026, #0D1C16);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 249, 241, 0.16);
            border-radius: 1.5rem;
            box-shadow: 0 24px 50px -15px rgba(5, 14, 10, 0.48);
            overflow: hidden;
        }
        .register-card .text-brand-navy { color: #FFF9F1 !important; }
        .register-card .text-muted { color: rgba(255, 249, 241, 0.7) !important; }
        .register-card .form-control, .register-card .form-select { background: rgba(255, 255, 255, 0.92); border: 0; color: #2F1F17; }
        .register-card .form-floating > label { color: #70635C; }
        .register-card .bg-light { background: rgba(255, 249, 241, 0.12) !important; }
        .nav-pills-custom .nav-link {
            color: rgba(255, 249, 241, 0.76);
            border-radius: 99px;
            font-weight: 600;
            padding: 0.5rem 1.25rem;
            transition: all var(--transition-speed) ease;
        }
        .nav-pills-custom .nav-link.active {
            background-color: var(--color-green);
            color: var(--color-white);
            box-shadow: 0 4px 10px rgba(185, 122, 87, 0.2);
        }
        .form-floating input:focus, .form-floating textarea:focus, .form-floating select:focus {
            border-color: var(--color-green) !important;
            box-shadow: 0 0 0 0.25rem rgba(185, 122, 87, 0.1) !important;
        }
        .ngo-3d-scene {
            min-height: 390px;
            display: grid;
            place-items: center;
            position: sticky;
            top: 7rem;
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
        @media (max-width: 991px) { .ngo-3d-scene { min-height: 270px; margin-bottom: 1.5rem; position: relative; top: auto; } .ngo-3d-caption { bottom: 20px; } }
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
    <div class="row justify-content-center align-items-start align-items-lg-center g-4">
        <div class="col-lg-4 col-md-10 order-lg-2">
            <aside class="ngo-3d-scene" aria-label="An NGO building, tree, and heart illustration">
                <i class="bi bi-tree-fill ngo-3d-tree" aria-hidden="true"></i>
                <div class="ngo-3d-building" aria-hidden="true"><i class="bi bi-building"></i><i class="bi bi-heart-fill"></i></div>
                <p class="ngo-3d-caption">Build your community impact profile</p>
            </aside>
        </div>
        <div class="col-lg-6 col-md-10">
            <div class="register-card p-4 p-md-5 auth-card-reveal">
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-brand-navy mb-1 auth-title-reveal" style="font-family: var(--font-heading);">Create Account</h2>
                    <p class="text-muted small">Join hands to drive social change.</p>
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

                <?php if ($success): ?>
                    <div class="alert alert-success" role="alert">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Role Selector Tabs -->
                <ul class="nav nav-pills nav-fill nav-pills-custom bg-light p-1 rounded-pill mb-4" id="regTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?php echo $activeTab === 'user' ? 'active' : ''; ?>" data-role="user" type="button">Volunteer or Donor</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $activeTab === 'ngo' ? 'active' : ''; ?>" data-role="ngo" type="button">NGO / Non-profit</button>
                    </li>
                </ul>

                <!-- Volunteer / Donor Registration -->
                <form method="POST" action="register.php" id="formUser" style="<?php echo $activeTab === 'user' ? '' : 'display:none;'; ?>">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="role" value="user">

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <select class="form-select" id="floatingSubRole" name="sub_role" required>
                                    <option value="volunteer" <?php echo $sub_role === 'volunteer' ? 'selected' : ''; ?>>Volunteer</option>
                                    <option value="donor" <?php echo $sub_role === 'donor' ? 'selected' : ''; ?>>Donor</option>
                                </select>
                                <label for="floatingSubRole">I want to join as</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="floatingName" name="name" placeholder="John Doe" value="<?php echo htmlspecialchars($name); ?>" required>
                                <label for="floatingName">Full Name</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="floatingEmailUser" name="email" placeholder="name@example.com" value="<?php echo htmlspecialchars($email); ?>" required>
                        <label for="floatingEmailUser">Email Address</label>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <div class="form-floating password-group-wrapper">
                                <input type="password" class="form-control" id="floatingPasswordUser" name="password" placeholder="Password" required>
                                <label for="floatingPasswordUser">Password</label>
                                <button type="button" class="password-toggle-btn" data-target="floatingPasswordUser" aria-label="Toggle password visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating password-group-wrapper">
                                <input type="password" class="form-control" id="floatingConfirmUser" name="confirm_password" placeholder="Confirm Password" required>
                                <label for="floatingConfirmUser">Confirm Password</label>
                                <button type="button" class="password-toggle-btn" data-target="floatingConfirmUser" aria-label="Toggle password visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Password Requirements Checklist (User) -->
                    <div class="pwd-checklist mb-4" id="userPwdChecklist">
                        <div class="pwd-checklist-title"><i class="bi bi-shield-lock me-1"></i> Password Standard</div>
                        <div class="row g-1">
                            <div class="col-6">
                                <div class="pwd-item" id="user-chk-len"><i class="bi bi-circle"></i> 8+ Characters</div>
                                <div class="pwd-item" id="user-chk-upper"><i class="bi bi-circle"></i> Uppercase (A-Z)</div>
                                <div class="pwd-item" id="user-chk-lower"><i class="bi bi-circle"></i> Lowercase (a-z)</div>
                            </div>
                            <div class="col-6">
                                <div class="pwd-item" id="user-chk-num"><i class="bi bi-circle"></i> Number (0-9)</div>
                                <div class="pwd-item" id="user-chk-sym"><i class="bi bi-circle"></i> Special Symbol (!@#$)</div>
                                <div class="pwd-item" id="user-chk-repeat"><i class="bi bi-circle"></i> No 3 repeated characters</div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand-success w-100 py-3 rounded-pill fw-bold text-white shadow-sm mb-3">
                        Register Account <i class="bi bi-person-check ms-2"></i>
                    </button>
                </form>

                <!-- NGO Registration -->
                <form method="POST" action="register.php" id="formNgo" style="<?php echo $activeTab === 'ngo' ? '' : 'display:none;'; ?>">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="role" value="ngo">

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="floatingOrgName" name="org_name" placeholder="Org Name" value="<?php echo htmlspecialchars($org_name); ?>" required>
                                <label for="floatingOrgName">Organisation Name</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="floatingReg" name="reg_number" placeholder="123-ABC" value="<?php echo htmlspecialchars($reg_number); ?>" required>
                                <label for="floatingReg">Govt Registration No.</label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="email" class="form-control" id="floatingEmailNgo" name="email" placeholder="name@org.com" value="<?php echo htmlspecialchars($email); ?>" required>
                                <label for="floatingEmailNgo">Official Email</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="floatingPhone" name="contact_phone" placeholder="9876543210" value="<?php echo htmlspecialchars($contact_phone); ?>" required>
                                <label for="floatingPhone">Contact Number</label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <select class="form-select" id="floatingCity" name="city" required>
                                    <option value="Noida" <?php echo $city === 'Noida' ? 'selected' : ''; ?>>Noida</option>
                                    <option value="Delhi" <?php echo $city === 'Delhi' ? 'selected' : ''; ?>>Delhi</option>
                                    <option value="Mumbai" <?php echo $city === 'Mumbai' ? 'selected' : ''; ?>>Mumbai</option>
                                    <option value="Bangalore" <?php echo $city === 'Bangalore' ? 'selected' : ''; ?>>Bangalore</option>
                                </select>
                                <label for="floatingCity">Operating City</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="floatingAddress" name="address" placeholder="123 Street" value="<?php echo htmlspecialchars($address); ?>" required>
                                <label for="floatingAddress">Office Address</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-floating mb-3">
                        <textarea class="form-control" placeholder="Tell us about your mission..." id="floatingDesc" name="description" style="height: 100px" required><?php echo htmlspecialchars($description); ?></textarea>
                        <label for="floatingDesc">Organisation Description</label>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <div class="form-floating password-group-wrapper">
                                <input type="password" class="form-control" id="floatingPasswordNgo" name="password" placeholder="Password" required>
                                <label for="floatingPasswordNgo">Password</label>
                                <button type="button" class="password-toggle-btn" data-target="floatingPasswordNgo" aria-label="Toggle password visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating password-group-wrapper">
                                <input type="password" class="form-control" id="floatingConfirmNgo" name="confirm_password" placeholder="Confirm" required>
                                <label for="floatingConfirmNgo">Confirm Password</label>
                                <button type="button" class="password-toggle-btn" data-target="floatingConfirmNgo" aria-label="Toggle password visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Password Requirements Checklist (NGO) -->
                    <div class="pwd-checklist mb-4" id="ngoPwdChecklist">
                        <div class="pwd-checklist-title"><i class="bi bi-shield-lock me-1"></i> Password Standard</div>
                        <div class="row g-1">
                            <div class="col-6">
                                <div class="pwd-item" id="ngo-chk-len"><i class="bi bi-circle"></i> 8+ Characters</div>
                                <div class="pwd-item" id="ngo-chk-upper"><i class="bi bi-circle"></i> Uppercase (A-Z)</div>
                                <div class="pwd-item" id="ngo-chk-lower"><i class="bi bi-circle"></i> Lowercase (a-z)</div>
                            </div>
                            <div class="col-6">
                                <div class="pwd-item" id="ngo-chk-num"><i class="bi bi-circle"></i> Number (0-9)</div>
                                <div class="pwd-item" id="ngo-chk-sym"><i class="bi bi-circle"></i> Special Symbol (!@#$)</div>
                                <div class="pwd-item" id="ngo-chk-repeat"><i class="bi bi-circle"></i> No 3 repeated characters</div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand-success w-100 py-3 rounded-pill fw-bold text-white shadow-sm mb-3">
                        Submit NGO Registration <i class="bi bi-building-check ms-2"></i>
                    </button>
                </form>

                <div class="text-center mt-3">
                    <span class="text-muted small">Already have an account? </span>
                    <a href="login.php" class="text-brand-navy small fw-bold">Sign In Here</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('#regTabs button');
    const formUser = document.getElementById('formUser');
    const formNgo = document.getElementById('formNgo');

    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            tabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            const role = this.getAttribute('data-role');
            if (role === 'user') {
                formUser.style.display = 'block';
                formNgo.style.display = 'none';
            } else {
                formUser.style.display = 'none';
                formNgo.style.display = 'block';
            }
        });
    });

    // Toggle password visibility buttons
    document.querySelectorAll('.password-toggle-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const targetInput = document.getElementById(targetId);
            if (!targetInput) return;
            const isPassword = targetInput.type === 'password';
            targetInput.type = isPassword ? 'text' : 'password';
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });

    // Setup live password strength indicators for User and NGO forms
    setupLivePasswordValidation('floatingPasswordUser', 'user');
    setupLivePasswordValidation('floatingPasswordNgo', 'ngo');

    function setupLivePasswordValidation(inputId, prefix) {
        const pwdInput = document.getElementById(inputId);
        if (!pwdInput) return;

        pwdInput.addEventListener('input', function() {
            const val = this.value;
            updateItem(`${prefix}-chk-len`, val.length >= 8);
            updateItem(`${prefix}-chk-upper`, /[A-Z]/.test(val));
            updateItem(`${prefix}-chk-lower`, /[a-z]/.test(val));
            updateItem(`${prefix}-chk-num`, /[0-9]/.test(val));
            updateItem(`${prefix}-chk-sym`, /[\W_]/.test(val));
            updateItem(`${prefix}-chk-repeat`, !/(.)\1\1/.test(val));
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

<?php include 'includes/footer.php'; ?>
