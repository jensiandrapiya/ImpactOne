<?php
/**
 * ImpactOne — NGO Profile
 * Create/update NGO profile and documents
 */
require_once __DIR__ . '/../config/app.php';
require_ngo();

$ngoId = $_SESSION['ngo_id'];

// Fetch current NGO profile
try {
    $stmt = $pdo->prepare("SELECT * FROM ngos WHERE id = ?");
    $stmt->execute([$ngoId]);
    $ngo = $stmt->fetch();
} catch (Exception $e) {
    error_log("Error fetching NGO profile: " . $e->getMessage());
    $ngo = [];
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        set_flash_message('error', 'Invalid security token');
    } else {
        try {
            $orgName = sanitize_input($_POST['org_name']);
            $description = sanitize_input($_POST['description']);
            $city = sanitize_input($_POST['city']);
            $address = sanitize_input($_POST['address']);
            $contactPhone = sanitize_input($_POST['contact_phone']);
            
            // Handle logo upload
            $logoPath = $ngo['logo'];
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = validate_file_upload($_FILES['logo'], ['jpg', 'jpeg', 'png', 'gif']);
                if ($uploadResult['valid']) {
                    $logoPath = upload_file($_FILES['logo'], 'uploads/ngo_documents/');
                } else {
                    set_flash_message('error', $uploadResult['error']);
                }
            }
            
            // Handle document upload
            $documentPath = $ngo['documents'];
            if (isset($_FILES['documents']) && $_FILES['documents']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = validate_file_upload($_FILES['documents'], ['pdf', 'doc', 'docx']);
                if ($uploadResult['valid']) {
                    $documentPath = upload_file($_FILES['documents'], 'uploads/ngo_documents/');
                } else {
                    set_flash_message('error', $uploadResult['error']);
                }
            }
            
            $updateStmt = $pdo->prepare("
                UPDATE ngos SET 
                    org_name = ?, 
                    description = ?, 
                    city = ?, 
                    address = ?, 
                    contact_phone = ?, 
                    logo = ?, 
                    documents = ?
                WHERE id = ?
            ");
            $updateStmt->execute([$orgName, $description, $city, $address, $contactPhone, $logoPath, $documentPath, $ngoId]);
            
            log_activity($pdo, $ngoId, 'ngo', 'Profile Updated', 'Updated NGO profile information');
            set_flash_message('success', 'Profile updated successfully');
            header('Location: profile.php');
            exit;
        } catch (Exception $e) {
            error_log("Profile update error: " . $e->getMessage());
            set_flash_message('error', 'Failed to update profile');
        }
    }
}

$pageTitle = 'ImpactOne | NGO Profile';
$pageStyles = <<<'CSS'
    .profile-header {
        background: linear-gradient(135deg, #4E3629 0%, #2C1E17 100%);
        color: white;
        padding: 2rem;
        border-radius: 1rem;
        margin-bottom: 2rem;
    }
    .logo-preview {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid white;
        background: var(--color-white);
    }
CSS;
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="profile-header">
                <div class="d-flex align-items-center gap-4">
                    <div>
                        <img src="<?php echo htmlspecialchars(upload_url($ngo['logo'] ?: 'https://via.placeholder.com/120'), ENT_QUOTES, 'UTF-8'); ?>" 
                             alt="NGO Logo" 
                             class="logo-preview">
                    </div>
                    <div>
                        <h2 class="fw-bold mb-1"><?php echo htmlspecialchars($ngo['org_name']); ?></h2>
                        <p class="mb-0 opacity-75"><?php echo htmlspecialchars($ngo['city']); ?></p>
                        <div class="mt-2">
                            <?php
                            $statusClass = match($ngo['verification_status']) {
                                'verified' => 'bg-success',
                                'pending' => 'bg-warning',
                                'rejected' => 'bg-danger',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $statusClass; ?>">
                                <?php echo ucfirst($ngo['verification_status']); ?>
                            </span>
                            <?php if ($ngo['verification_status'] === 'rejected'): ?>
                                <span class="badge bg-danger ms-2">Contact admin for details</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card-custom p-4">
                <h5 class="fw-bold mb-4">Edit Profile</h5>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_field(); ?>">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Organization Name</label>
                            <input type="text" name="org_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($ngo['org_name']); ?>" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Email (Read-only)</label>
                            <input type="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($ngo['email']); ?>" readonly disabled>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Registration Number (Read-only)</label>
                            <input type="text" class="form-control" 
                                   value="<?php echo htmlspecialchars($ngo['reg_number']); ?>" readonly disabled>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" 
                                   value="<?php echo htmlspecialchars($ngo['city']); ?>" required>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($ngo['address']); ?></textarea>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Contact Phone</label>
                            <input type="tel" name="contact_phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($ngo['contact_phone']); ?>" required>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($ngo['description']); ?></textarea>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Logo</label>
                            <input type="file" name="logo" class="form-control" accept="image/*">
                            <?php if ($ngo['logo']): ?>
                                <small class="text-muted">Current: <?php echo basename($ngo['logo']); ?></small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Registration Documents</label>
                            <input type="file" name="documents" class="form-control" accept=".pdf,.doc,.docx">
                            <?php if (!empty($ngo['documents'])): ?>
                                <small class="text-muted">Current: <?php echo basename($ngo['documents']); ?></small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
