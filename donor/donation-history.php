<?php
/**
 * ImpactOne — Donor Donation History
 * Previous donations with status
 */
require_once __DIR__ . '/../config/app.php';
require_donor();

$userId = $_SESSION['user_id'];

// Handle filters
$statusFilter = $_GET['status'] ?? '';
$typeFilter = $_GET['type'] ?? '';

// Fetch donation history
try {
    $sql = "
        SELECT d.*, c.title as campaign_title, n.org_name
        FROM donations d
        LEFT JOIN campaigns c ON d.campaign_id = c.id
        LEFT JOIN ngos n ON d.ngo_id = n.id
        WHERE d.donor_id = ?
    ";
    
    $params = [$userId];
    
    if ($statusFilter) {
        $sql .= " AND d.status = ?";
        $params[] = $statusFilter;
    }
    
    if ($typeFilter) {
        $sql .= " AND d.donation_type = ?";
        $params[] = $typeFilter;
    }
    
    $sql .= " ORDER BY d.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $donations = $stmt->fetchAll();
    
    // Statistics
    $stats = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
            SUM(CASE WHEN donation_type = 'money' AND status = 'approved' THEN amount ELSE 0 END) as total_amount
        FROM donations WHERE donor_id = ?
    ");
    $stats->execute([$userId]);
    $donationStats = $stats->fetch();
    
} catch (Exception $e) {
    error_log("Error fetching donations: " . $e->getMessage());
    $donations = [];
    $donationStats = ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0, 'total_amount' => 0];
}

$pageTitle = 'ImpactOne | Donation History';
$pageStyles = <<<'CSS'
    .status-badge {
        font-size: 0.85rem;
        padding: 0.35rem 0.75rem;
    }
CSS;
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-0">Donation History</h2>
            <p class="text-muted mb-0 small">Track all your donations and their status</p>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card-custom p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Donations</div>
                        <div class="fw-bold fs-5"><?php echo $donationStats['total']; ?></div>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary" style="width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-gift"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-custom p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Approved</div>
                        <div class="fw-bold fs-5 text-success"><?php echo $donationStats['approved']; ?></div>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 text-success" style="width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-custom p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Pending</div>
                        <div class="fw-bold fs-5 text-warning"><?php echo $donationStats['pending']; ?></div>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning" style="width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-clock"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-custom p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Amount</div>
                        <div class="fw-bold fs-5">₹<?php echo number_format($donationStats['total_amount'] ?: 0); ?></div>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 text-success" style="width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card-custom p-3 mb-4">
        <div class="row g-3">
            <div class="col-md-4">
                <select name="status" class="form-select" onchange="location.href='?status='+this.value+'&type=<?php echo $typeFilter; ?>'">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-4">
                <select name="type" class="form-select" onchange="location.href='?type='+this.value+'&status=<?php echo $statusFilter; ?>'">
                    <option value="">All Types</option>
                    <option value="money" <?php echo $typeFilter === 'money' ? 'selected' : ''; ?>>Money</option>
                    <option value="food" <?php echo $typeFilter === 'food' ? 'selected' : ''; ?>>Food</option>
                    <option value="clothes" <?php echo $typeFilter === 'clothes' ? 'selected' : ''; ?>>Clothes</option>
                    <option value="books" <?php echo $typeFilter === 'books' ? 'selected' : ''; ?>>Books</option>
                    <option value="school_kits" <?php echo $typeFilter === 'school_kits' ? 'selected' : ''; ?>>School Kits</option>
                    <option value="medicines" <?php echo $typeFilter === 'medicines' ? 'selected' : ''; ?>>Medicines</option>
                </select>
            </div>
        </div>
    </div>
    
    <?php if (empty($donations)): ?>
        <div class="card-custom p-5 text-center">
            <i class="bi bi-inbox fs-1 text-muted mb-3"></i>
            <h5 class="fw-bold mb-2">No Donations Yet</h5>
            <p class="text-muted mb-4">Start making a difference by donating to a campaign</p>
            <a href="active-campaigns.php" class="btn btn-primary">Browse Campaigns</a>
        </div>
    <?php else: ?>
        <div class="card-custom">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Receipt No</th>
                            <th>Campaign/NGO</th>
                            <th>Type</th>
                            <th>Amount/Details</th>
                            <th>Method</th>
                            <th>Transaction ID</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($donations as $donation): ?>
                            <tr>
                                <td>
                                    <code class="small"><?php echo htmlspecialchars($donation['receipt_no']); ?></code>
                                </td>
                                <td>
                                    <div class="fw-medium"><?php echo htmlspecialchars($donation['campaign_title'] ?: 'Direct Donation'); ?></div>
                                    <div class="text-muted small"><?php echo htmlspecialchars($donation['org_name'] ?? ''); ?></div>
                                </td>
                                <td><?php echo ucfirst($donation['donation_type']); ?></td>
                                <td>
                                    <?php if ($donation['donation_type'] === 'money'): ?>
                                        <strong>₹<?php echo number_format($donation['amount']); ?></strong>
                                    <?php else: ?>
                                        <small class="text-muted"><?php echo htmlspecialchars(substr($donation['details'] ?? '', 0, 50)); ?>...</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-capitalize small fw-semibold"><?php echo htmlspecialchars(str_replace('_', ' ', $donation['payment_method'] ?? 'N/A')); ?></td>
                                <td><?php if (!empty($donation['transaction_id'])): ?><code class="small"><?php echo htmlspecialchars($donation['transaction_id']); ?></code><?php else: ?><span class="text-muted small">—</span><?php endif; ?></td>
                                <td>
                                    <?php
                                    $statusClass = match($donation['status']) {
                                        'pending' => 'bg-warning',
                                        'approved' => 'bg-success',
                                        'rejected' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge status-badge <?php echo $statusClass; ?>">
                                        <?php echo $donation['status'] === 'approved' ? 'Verified' : ucfirst($donation['status']); ?>
                                    </span>
                                </td>
                                <td class="text-muted small"><?php echo date('M d, Y', strtotime($donation['created_at'])); ?></td>
                                <td>
                                    <a href="receipts.php?receipt=<?php echo rawurlencode($donation['receipt_no']); ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-<?php echo $donation['donation_type'] === 'money' ? 'receipt' : 'award'; ?>"></i>
                                        <?php echo $donation['status'] === 'pending' && ($donation['payment_method'] ?? '') === 'UPI_SIMULATION' ? 'View Simulation' : ($donation['donation_type'] === 'money' ? 'Receipt' : 'Certificate'); ?>
                                    </a>
                                    <?php if ($donation['status'] === 'approved'): ?>
                                        <a href="donation-certificate.php?receipt=<?php echo rawurlencode($donation['receipt_no']); ?>" class="btn btn-sm btn-outline-success ms-1">
                                            <i class="bi bi-award"></i> Certificate
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
