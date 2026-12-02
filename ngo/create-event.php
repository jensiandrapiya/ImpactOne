<?php
/**
 * ImpactOne — NGO Create Event
 * Create new social event
 */
require_once __DIR__ . '/../config/app.php';
require_ngo();

$ngoId = $_SESSION['ngo_id'];

// Handle event creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('error', 'Invalid security token');
    } else {
        try {
            $title = sanitize_input($_POST['title']);
            $description = sanitize_input($_POST['description']);
            $eventDate = sanitize_input($_POST['event_date']);
            $location = sanitize_input($_POST['location']);
            $city = sanitize_input($_POST['city']);
            $category = sanitize_input($_POST['category']);
            $volsNeeded = intval($_POST['vols_needed']);
            $skillsNeeded = sanitize_input($_POST['skills_needed'] ?? '');
            
            // Handle event image upload
            $imagePath = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = validate_file_upload($_FILES['image'], ['jpg', 'jpeg', 'png', 'gif']);
                if ($uploadResult['valid']) {
                    $imagePath = upload_file($_FILES['image'], 'uploads/campaign_images/');
                } else {
                    set_flash_message('error', $uploadResult['error']);
                }
            }
            
            // Check auto-approve setting
            $autoApprove = $pdo->query("SELECT value FROM settings WHERE `key` = 'auto_approve_events'")->fetchColumn();
            $status = ($autoApprove === '1') ? 'approved' : 'pending';
            
            $stmt = $pdo->prepare("
                INSERT INTO events (ngo_id, title, description, event_date, location, city, vols_needed, category, image, skills_required, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$ngoId, $title, $description, $eventDate, $location, $city, $volsNeeded, $category, $imagePath, $skillsNeeded, $status]);
            
            log_activity($pdo, $ngoId, 'ngo', 'Event Created', "Created event: $title");
            set_flash_message('success', 'Event created successfully' . ($status === 'pending' ? ' and pending admin approval' : ''));
            header('Location: manage-events.php');
            exit;
        } catch (Exception $e) {
            error_log("Event creation error: " . $e->getMessage());
            set_flash_message('error', 'Failed to create event');
        }
    }
}

$cities = $pdo->query("SELECT name FROM cities ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
$pageTitle = 'ImpactOne | Create Event';
$pageStyles = <<<'CSS'
    .form-label {
        font-weight: 500;
    }
CSS;
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex align-items-center mb-4">
                <a href="manage-events.php" class="btn btn-outline-secondary me-3">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div>
                    <h2 class="h4 mb-0 fw-bold">Create New Event</h2>
                    <p class="text-muted mb-0 small">Create a new volunteer event for your NGO</p>
                </div>
            </div>
            
            <div class="card-custom p-4">
                <form method="POST" enctype="multipart/form-data">
                    <?php csrf_field(); ?>
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Event Title *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Event Date & Time *</label>
                            <input type="datetime-local" name="event_date" class="form-control" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Category *</label>
                            <select name="category" class="form-select" required>
                                <option value="">Select category</option>
                                <option value="Environment">Environment</option>
                                <option value="Healthcare">Healthcare</option>
                                <option value="Education">Education</option>
                                <option value="Community">Community</option>
                                <option value="Hunger Relief">Hunger Relief</option>
                                <option value="Animal Welfare">Animal Welfare</option>
                                <option value="Senior Care">Senior Care</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Location *</label>
                            <input type="text" name="location" class="form-control" placeholder="e.g. Sector 62 Park" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">City *</label>
                            <select name="city" class="form-select" required>
                                <option value="">Select city</option>
                                <?php foreach ($cities as $c): ?>
                                    <option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Volunteers Needed *</label>
                            <input type="number" name="vols_needed" class="form-control" min="1" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Required Skills (Optional)</label>
                            <input type="text" name="skills_needed" class="form-control" placeholder="e.g., First Aid, Teaching, Driving">
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Description *</label>
                            <textarea name="description" class="form-control" rows="5" required></textarea>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Event Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <small class="text-muted">Recommended size: 1200x600px</small>
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-calendar-plus me-2"></i>Create Event
                            </button>
                            <a href="manage-events.php" class="btn btn-outline-secondary ms-2">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
