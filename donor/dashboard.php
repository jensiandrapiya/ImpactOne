<?php
/**
 * ImpactOne — Donor Dashboard
 * Donor overview: active campaigns and donation summary
 */
require_once __DIR__ . '/../config/app.php';
require_donor();

$userId = $_SESSION['user_id'];

// Fetch dashboard statistics
try {
    // Total donated amount
    $totalDonated = $pdo->prepare("SELECT SUM(amount) FROM donations WHERE donor_id = ? AND status = 'approved' AND donation_type = 'money'");
    $totalDonated->execute([$userId]);
    $totalDonatedAmount = $totalDonated->fetchColumn() ?: 0;
    
    // Total donations count
    $totalDonations = $pdo->prepare("SELECT COUNT(*) FROM donations WHERE donor_id = ?");
    $totalDonations->execute([$userId]);
    $totalDonationsCount = $totalDonations->fetchColumn();
    
    // Money donations
    $moneyDonations = $pdo->prepare("SELECT COUNT(*) FROM donations WHERE donor_id = ? AND donation_type = 'money'");
    $moneyDonations->execute([$userId]);
    $moneyDonationsCount = $moneyDonations->fetchColumn();
    
    // In-kind donations
    $inKindDonations = $pdo->prepare("SELECT COUNT(*) FROM donations WHERE donor_id = ? AND donation_type != 'money'");
    $inKindDonations->execute([$userId]);
    $inKindDonationsCount = $inKindDonations->fetchColumn();
    
    // Recent donations
    $recentDonations = $pdo->prepare("
        SELECT d.*, c.title as campaign_title, n.org_name
        FROM donations d
        LEFT JOIN campaigns c ON d.campaign_id = c.id
        LEFT JOIN ngos n ON d.ngo_id = n.id
        WHERE d.donor_id = ?
        ORDER BY d.created_at DESC
        LIMIT 5
    ");
    $recentDonations->execute([$userId]);
    $recentDonationsList = $recentDonations->fetchAll();
    
    // Recommended campaigns (active campaigns not donated to)
    $recommendedCampaigns = $pdo->prepare("
        SELECT c.*, n.org_name, n.logo
        FROM campaigns c
        JOIN ngos n ON c.ngo_id = n.id
        WHERE c.status = 'active'
        AND c.id NOT IN (SELECT campaign_id FROM donations WHERE donor_id = ? AND campaign_id IS NOT NULL)
        ORDER BY c.created_at DESC
        LIMIT 3
    ");
    $recommendedCampaigns->execute([$userId]);
    $recommendedList = $recommendedCampaigns->fetchAll();
    
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $totalDonatedAmount = 0;
    $totalDonationsCount = 0;
    $moneyDonationsCount = 0;
    $inKindDonationsCount = 0;
    $recentDonationsList = [];
    $recommendedList = [];
}

$pageTitle = 'ImpactOne | Donor Dashboard';
$pageStyles = <<<'CSS'
    .stat-card {
        transition: transform 0.2s ease;
    }
    .stat-card:hover {
        transform: translateY(-4px);
    }
    .stat-icon {
        width: 56px;
        height: 56px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
CSS;
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card-custom stat-card">
                <div class="stat-card">
                    <div>
                        <h6 class="text-muted mb-1">Total Donated</h6>
                        <h3 class="fw-bold mb-0">₹<?php echo number_format($totalDonatedAmount); ?></h3>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card-custom stat-card">
                <div class="stat-card">
                    <div>
                        <h6 class="text-muted mb-1">Total Donations</h6>
                        <h3 class="fw-bold mb-0"><?php echo $totalDonationsCount; ?></h3>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-gift"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card-custom stat-card">
                <div class="stat-card">
                    <div>
                        <h6 class="text-muted mb-1">Money Donations</h6>
                        <h3 class="fw-bold mb-0"><?php echo $moneyDonationsCount; ?></h3>
                    </div>
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-currency-rupee"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card-custom stat-card">
                <div class="stat-card">
                    <div>
                        <h6 class="text-muted mb-1">In-Kind Donations</h6>
                        <h3 class="fw-bold mb-0"><?php echo $inKindDonationsCount; ?></h3>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Recent Donations -->
        <div class="col-lg-8">
            <div class="card-custom p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Recent Donations</h5>
                    <a href="donation-history.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                
                <?php if (empty($recentDonationsList)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 mb-3"></i>
                        <p>No donations yet</p>
                        <a href="active-campaigns.php" class="btn btn-primary">Browse Campaigns</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Campaign/NGO</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentDonationsList as $donation): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-medium"><?php echo htmlspecialchars($donation['campaign_title'] ?: 'Direct Donation'); ?></div>
                                            <div class="text-muted small"><?php echo htmlspecialchars($donation['org_name'] ?? ''); ?></div>
                                        </td>
                                        <td><?php echo ucfirst($donation['donation_type']); ?></td>
                                        <td>
                                            <?php if ($donation['donation_type'] === 'money'): ?>
                                                ₹<?php echo number_format($donation['amount']); ?>
                                            <?php else: ?>
                                                <span class="text-muted small">Items</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $statusClass = match($donation['status']) {
                                                'pending' => 'bg-warning',
                                                'approved' => 'bg-success',
                                                'rejected' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($donation['status']); ?></span>
                                        </td>
                                        <td class="text-muted small"><?php echo date('M d, Y', strtotime($donation['created_at'])); ?></td>
                                        <td>
                                            <a href="receipts.php?receipt=<?php echo rawurlencode($donation['receipt_no']); ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-receipt"></i> Receipt
                                            </a>
                                            <?php if ($donation['status'] === 'approved'): ?><a href="donation-certificate.php?receipt=<?php echo rawurlencode($donation['receipt_no']); ?>" class="btn btn-sm btn-outline-success mt-1"><i class="bi bi-award"></i> Certificate</a><?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recommended Campaigns -->
        <div class="col-lg-4">
            <div class="card-custom p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Recommended Campaigns</h5>
                    <a href="active-campaigns.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                
                <?php if (empty($recommendedList)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-gift fs-1 mb-2"></i>
                        <p class="small">No new campaigns</p>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($recommendedList as $campaign): ?>
                            <div class="border rounded p-3">
                                <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($campaign['title']); ?></h6>
                                <p class="text-muted small mb-2"><?php echo htmlspecialchars($campaign['org_name']); ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">₹<?php echo number_format($campaign['raised_amount']); ?> / ₹<?php echo number_format($campaign['goal_amount']); ?></small>
                                    <a href="donate-now.php?campaign_id=<?php echo $campaign['id']; ?>" class="btn btn-sm btn-success">
                                        Donate
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
