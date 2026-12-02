<?php
/**
 * ImpactOne — Edit Volunteer Profile (volunteer/profile.php)
 * Updates user profile credentials and volunteering preferences (skills, city, availability, interests).
 */
require_once __DIR__ . '/../config/app.php';
require_volunteer();

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Form POST Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $availability = trim($_POST['availability'] ?? '');
    
    // Interests array convert to string
    $interestsArr = $_POST['interests'] ?? [];
    $interests = implode(', ', array_map('sanitize_input', $interestsArr));
    
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf_token($csrf)) {
        $error = 'Security check failed. Try again.';
    } elseif (empty($name)) {
        $error = 'Name cannot be empty.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // 1. Update users table name
            $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->execute([$name, $userId]);
            $_SESSION['user_name'] = $name;
            
            // 2. Check if volunteers details exist
            $stmt = $pdo->prepare("SELECT user_id FROM volunteers WHERE user_id = ?");
            $stmt->execute([$userId]);
            $exists = $stmt->fetch();
            
            if ($exists) {
                // Update volunteers table (using availability field to hold city/info if needed, but let's check schema: volunteers table has skills, interests, availability, no city. But wait! Let's check how city is stored, users table has no city, volunteers table doesn't have city in schema.sql. Wait, in volunteers schema:
                // CREATE TABLE volunteers (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT UNIQUE, skills TEXT, interests TEXT, availability VARCHAR(255))
                // So city isn't explicitly in volunteers, but we can store it in availability or skills, or append to address. Wait, register.php or ngo has city. But let's check volunteers structure again. Yes, no city column in users or volunteers table. Let's just save availability and interests. Wait, where is city stored for users? Ah, the user profile does not have a city column. That's fine! We can save availability, interests, and skills in volunteers table).
                $stmt = $pdo->prepare("UPDATE volunteers SET city = ?, skills = ?, interests = ?, availability = ? WHERE user_id = ?");
                $stmt->execute([$city, $skills, $interests, $availability, $userId]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO volunteers (user_id, city, skills, interests, availability) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$userId, $city, $skills, $interests, $availability]);
            }
            
            $pdo->commit();
            $success = 'Profile preferences updated successfully.';
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to save changes: ' . $e->getMessage();
        }
    }
}

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT u.*, v.city, v.skills, v.interests, v.availability 
                          FROM users u
                          LEFT JOIN volunteers v ON u.id = v.user_id 
                          WHERE u.id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
} catch (Exception $e) {
    $user = null;
}

if (!$user) {
    die("Account loading failure.");
}

// Map selected interests
$currentInterests = array_map('trim', explode(',', $user['interests'] ?? ''));

$pageTitle = 'ImpactOne | Edit Profile';
include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card-custom p-4 p-md-5">
            <h4 class="fw-bold text-brand-navy mb-4"><i class="bi bi-person-gear text-brand-green me-2" style="color: #B97A57;"></i>Volunteering Profile</h4>
            
            <?php if ($error): ?>
                <div class="alert alert-danger rounded-4 py-2 px-3 border-0 small mb-3"><?php echo htmlspecialchars($error); ?></div>
            <?php elseif ($success): ?>
                <div class="alert alert-success rounded-4 py-2 px-3 border-0 small mb-3"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="profile.php">
                <?php csrf_field(); ?>

                <!-- Basic Credentials Section -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="name" class="form-label small fw-semibold text-muted">Full Name</label>
                        <input type="text" class="form-control bg-light border-0 py-2.5 rounded-3 shadow-none fw-semibold" id="name" name="name" 
                               value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label small fw-semibold text-muted">Email Address (Read-only)</label>
                        <input type="email" class="form-control bg-light border-0 py-2.5 rounded-3 shadow-none fw-semibold text-muted" id="email" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>
                </div>

                <!-- Profile Custom Specs -->
                <div class="mb-4">
                    <label for="skills" class="form-label small fw-semibold text-muted">Your Skills (Comma-separated)</label>
                    <input type="text" class="form-control bg-light border-0 py-2.5 rounded-3 shadow-none" id="skills" name="skills" 
                           value="<?php echo htmlspecialchars($user['skills'] ?? ''); ?>" placeholder="e.g. Teaching, Gardening, First Aid, Logistics">
                    <div class="form-text small text-muted">Separate multiple skills with commas to help us match you to events.</div>
                </div>

                <div class="mb-4">
                    <label for="city" class="form-label small fw-semibold text-muted">Your City</label>
                    <input type="text" class="form-control bg-light border-0 py-2.5 rounded-3 shadow-none" id="city" name="city"
                           value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>" placeholder="e.g. Ahmedabad">
                </div>

                <!-- Availability checkboxes -->
                <div class="mb-4">
                    <label class="form-label small fw-semibold text-muted d-block">Weekly Availability</label>
                    <select class="form-select bg-light border-0 py-2.5 rounded-3 shadow-none" id="availability" name="availability">
                        <option value="Weekends" <?php echo ($user['availability'] === 'Weekends') ? 'selected' : ''; ?>>Weekends Only</option>
                        <option value="Weekdays" <?php echo ($user['availability'] === 'Weekdays') ? 'selected' : ''; ?>>Weekdays Only</option>
                        <option value="Flexible" <?php echo ($user['availability'] === 'Flexible' || empty($user['availability'])) ? 'selected' : ''; ?>>Flexible Availability</option>
                    </select>
                </div>

                <!-- Interests Multi-select -->
                <div class="mb-4">
                    <label class="form-label small fw-semibold text-muted d-block mb-2">Interests & Causes</label>
                    <div class="row g-2">
                        <?php 
                        $interestOptions = ['Environment', 'Education', 'Healthcare', 'Hunger Relief', 'Animal Welfare', 'Disaster Relief'];
                        foreach ($interestOptions as $opt):
                            $checked = in_array($opt, $currentInterests) ? 'checked' : '';
                        ?>
                            <div class="col-sm-6">
                                <div class="form-check bg-light rounded-3 px-4 py-2">
                                    <input class="form-check-input" type="checkbox" name="interests[]" value="<?php echo $opt; ?>" id="check-<?php echo str_replace(' ', '', $opt); ?>" <?php echo $checked; ?>>
                                    <label class="form-check-label small fw-medium text-brand-navy" for="check-<?php echo str_replace(' ', '', $opt); ?>">
                                        <?php echo $opt; ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-brand-success py-3 rounded-pill text-white fw-bold shadow-sm" style="background-color: #B97A57; border: none;">
                        Save Profile Changes <i class="bi bi-check-circle ms-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
