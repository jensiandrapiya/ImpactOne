<?php
/**
 * ImpactOne — NGO Create Campaign
 * Create donation campaign
 */
require_once __DIR__ . '/../config/app.php';
require_ngo();

$ngoId = $_SESSION['ngo_id'];

// Handle campaign creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('error', 'Invalid security token');
    } else {
        try {
            $title = sanitize_input($_POST['title']);
            $description = sanitize_input($_POST['description']);
            $goalAmount = floatval($_POST['goal_amount']);
            $category = sanitize_input($_POST['category']);
            $itemNeeds = sanitize_input($_POST['item_needs'] ?? '');
            
            // Handle campaign image upload
            $imagePath = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = validate_file_upload($_FILES['image'], ['jpg', 'jpeg', 'png', 'gif']);
                if ($uploadResult['valid']) {
                    $imagePath = upload_file($_FILES['image'], 'uploads/campaign_images/');
                } else {
                    set_flash_message('error', $uploadResult['error']);
                }
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO campaigns (ngo_id, title, description, goal_amount, category, image, needed_items, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            $stmt->execute([$ngoId, $title, $description, $goalAmount, $category, $imagePath, $itemNeeds]);
            
            log_activity($pdo, $ngoId, 'ngo', 'Campaign Created', "Created campaign: $title");
            set_flash_message('success', 'Campaign created successfully');
            header('Location: manage-campaigns.php');
            exit;
        } catch (Exception $e) {
            error_log("Campaign creation error: " . $e->getMessage());
            set_flash_message('error', 'Failed to create campaign');
        }
    }
}

$pageTitle = 'ImpactOne | Create Campaign';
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
                <a href="manage-campaigns.php" class="btn btn-outline-secondary me-3">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div>
                    <h2 class="h4 mb-0 fw-bold">Create Donation Campaign</h2>
                    <p class="text-muted mb-0 small">Create a new fundraising campaign for your NGO</p>
                </div>
            </div>
            
            <div class="card-custom p-4">
                <form method="POST" enctype="multipart/form-data">
                    <?php csrf_field(); ?>
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Campaign Title *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Category *</label>
                            <select name="category" class="form-select" required>
                                <option value="">Select category</option>
                                <option value="Education">Education</option>
                                <option value="Healthcare">Healthcare</option>
                                <option value="Hunger Relief">Hunger Relief</option>
                                <option value="Environment">Environment</option>
                                <option value="Disaster Relief">Disaster Relief</option>
                                <option value="Animal Welfare">Animal Welfare</option>
                                <option value="Senior Care">Senior Care</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Goal Amount (₹) *</label>
                            <input type="number" name="goal_amount" class="form-control" min="1000" step="100" required>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Description *</label>
                            <textarea name="description" class="form-control" rows="5" required></textarea>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Item Needs (Optional)</label>
                            <textarea name="item_needs" class="form-control" rows="3" placeholder="List specific items needed (e.g., 50 school kits, 100 blankets)"></textarea>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Campaign Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <small class="text-muted">Recommended size: 1200x600px</small>
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-gift-fill me-2"></i>Create Campaign
                            </button>
                            <a href="manage-campaigns.php" class="btn btn-outline-secondary ms-2">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
