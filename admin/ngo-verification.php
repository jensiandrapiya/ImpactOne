<?php
/**
 * Admin NGO Verification Module
 * Review NGO registration details, inspect legal documents, approve or reject applications.
 */
require_once __DIR__ . '/../config/app.php';
require_admin();

$pageTitle = 'ImpactOne | NGO Verification';

// Handle Verification Decision (Approve / Reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_ngo') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $ngoId = intval($_POST['ngo_id']);
        $decision = $_POST['status'] === 'verified' ? 'verified' : 'rejected';
        $remarks = trim($_POST['remarks'] ?? '');

        $stmt = $pdo->prepare("UPDATE ngos SET verification_status = ?, verification_remarks = ? WHERE id = ?");
        $stmt->execute([$decision, $remarks, $ngoId]);

        // Send notification to NGO
        $stmtNotif = $pdo->prepare("INSERT INTO notifications (recipient_id, recipient_type, title, message) VALUES (?, 'ngo', ?, ?)");
        $title = $decision === 'verified' ? 'NGO Verification Approved!' : 'NGO Verification Status Update';
        $msg = $decision === 'verified' 
            ? 'Congratulations! Your NGO registration has been verified on ImpactOne.' 
            : 'Your NGO application was reviewed. Remark: ' . $remarks;
        $stmtNotif->execute([$ngoId, $title, $msg]);

        log_activity($pdo, $_SESSION['admin_id'], 'admin', 'NGO Verification Updated', "NGO #{$ngoId} set to {$decision}");
        set_flash_message('success', "NGO verification status updated to {$decision}.");
        header("Location: " . BASE_URL . "/admin/ngo-verification.php");
        exit();
    }
}

// Fetch selected NGO for detail inspection
$selectedId = intval($_GET['id'] ?? 0);
$selectedNGO = null;
$selectedDocs = [];

if ($selectedId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM ngos WHERE id = ?");
    $stmt->execute([$selectedId]);
    $selectedNGO = $stmt->fetch();

    if ($selectedNGO) {
        $stmtDocs = $pdo->prepare("SELECT * FROM ngo_documents WHERE ngo_id = ?");
        $stmtDocs->execute([$selectedId]);
        $selectedDocs = $stmtDocs->fetchAll();
    }
}

// Fetch list of all NGOs
$filterStatus = $_GET['status'] ?? 'pending';
$sql = "SELECT * FROM ngos WHERE 1=1";
$params = [];

if ($filterStatus !== 'all') {
    $sql .= " AND verification_status = ?";
    $params[] = $filterStatus;
}
$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ngos = $stmt->fetchAll();

include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="row g-4">
    <!-- NGO List -->
    <div class="col-12 col-lg-6">
        <div class="card-custom p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0 text-brand-navy">NGO Verification Applications</h5>
                <div class="btn-group btn-group-sm">
                    <a href="?status=pending" class="btn btn-outline-warning <?php echo $filterStatus === 'pending' ? 'active' : ''; ?>">Pending</a>
                    <a href="?status=verified" class="btn btn-outline-success <?php echo $filterStatus === 'verified' ? 'active' : ''; ?>">Verified</a>
                    <a href="?status=all" class="btn btn-outline-navy <?php echo $filterStatus === 'all' ? 'active' : ''; ?>">All</a>
                </div>
            </div>

            <div class="list-group list-group-flush">
                <?php if (empty($ngos)): ?>
                    <div class="text-center py-4 text-muted">No NGOs found for this filter.</div>
                <?php else: ?>
                    <?php foreach ($ngos as $n): ?>
                        <a href="?id=<?php echo $n['id']; ?>&status=<?php echo $filterStatus; ?>" class="list-group-item list-group-item-action p-3 rounded-3 mb-2 border <?php echo ($selectedId === $n['id']) ? 'border-primary bg-light' : ''; ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($n['org_name']); ?></h6>
                                    <div class="small text-muted mb-1"><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($n['city']); ?> | Reg: <?php echo htmlspecialchars($n['reg_number']); ?></div>
                                </div>
                                <span class="badge bg-<?php echo $n['verification_status'] === 'verified' ? 'success' : ($n['verification_status'] === 'rejected' ? 'danger' : 'warning text-dark'); ?>">
                                    <?php echo ucfirst($n['verification_status']); ?>
                                </span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Selected NGO Review Panel -->
    <div class="col-12 col-lg-6">
        <div class="card-custom p-4">
            <?php if (!$selectedNGO): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-shield-check fs-1 text-primary d-block mb-3"></i>
                    Select an NGO from the list on the left to inspect legal documents and perform verification.
                </div>
            <?php else: ?>
                <h5 class="fw-bold mb-1 text-brand-navy"><?php echo htmlspecialchars($selectedNGO['org_name']); ?></h5>
                <p class="text-muted small mb-3">Email: <?php echo htmlspecialchars($selectedNGO['email']); ?> | Phone: <?php echo htmlspecialchars($selectedNGO['contact_phone']); ?></p>
                
                <div class="bg-light p-3 rounded-3 mb-3 small">
                    <strong>Registration Number:</strong> <?php echo htmlspecialchars($selectedNGO['reg_number']); ?><br>
                    <strong>Address:</strong> <?php echo htmlspecialchars($selectedNGO['address']); ?>, <?php echo htmlspecialchars($selectedNGO['city']); ?><br>
                    <strong>Description:</strong> <?php echo htmlspecialchars($selectedNGO['description']); ?>
                </div>

                <h6 class="fw-bold mb-2 text-brand-navy">Uploaded Legal Documents</h6>
                <?php if (empty($selectedDocs)): ?>
                    <div class="alert alert-warning py-2 small">No legal documents (80G, 12A, Reg Cert) uploaded yet.</div>
                <?php else: ?>
                    <div class="list-group mb-4">
                        <?php foreach ($selectedDocs as $doc): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                                <span class="small font-monospace"><i class="bi bi-file-earmark-pdf text-danger me-2"></i><?php echo htmlspecialchars($doc['doc_type']); ?></span>
                                <a href="<?php echo BASE_URL . '/' . htmlspecialchars($doc['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-navy py-0 rounded-pill">View File</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Decision Form -->
                <form method="POST" action="" class="border-top pt-3">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="verify_ngo">
                    <input type="hidden" name="ngo_id" value="<?php echo $selectedNGO['id']; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Verification Remarks</label>
                        <textarea name="remarks" class="form-control form-control-sm" rows="2" placeholder="Add optional remarks for the NGO..."><?php echo htmlspecialchars($selectedNGO['verification_remarks'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" name="status" value="verified" class="btn btn-brand-success flex-grow-1 rounded-pill">
                            <i class="bi bi-check-circle me-1"></i> Approve NGO
                        </button>
                        <button type="submit" name="status" value="rejected" class="btn btn-outline-danger flex-grow-1 rounded-pill">
                            <i class="bi bi-x-circle me-1"></i> Reject
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
