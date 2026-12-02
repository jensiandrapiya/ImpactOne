<?php
/**
 * ImpactOne — NGO Manage Campaigns
 * Manage donation campaigns and donor list
 */
require_once __DIR__ . '/../config/app.php';
require_ngo();

$ngoId = $_SESSION['ngo_id'];

// Handle campaign status update
if (isset($_GET['toggle_status']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    try {
        $campaignId = intval($_GET['toggle_status']);
        $stmt = $pdo->prepare("SELECT status FROM campaigns WHERE id = ? AND ngo_id = ?");
        $stmt->execute([$campaignId, $ngoId]);
        $campaign = $stmt->fetch();
        
        if ($campaign) {
            $newStatus = ($campaign['status'] === 'active') ? 'paused' : 'active';
            $pdo->prepare("UPDATE campaigns SET status = ? WHERE id = ?")->execute([$newStatus, $campaignId]);
            log_activity($pdo, $ngoId, 'ngo', 'Campaign Status Changed', "Campaign ID $campaignId set to $newStatus");
            set_flash_message('success', 'Campaign status updated');
        }
    } catch (Exception $e) {
        error_log("Campaign status update error: " . $e->getMessage());
        set_flash_message('error', 'Failed to update campaign status');
    }
    header('Location: manage-campaigns.php');
    exit;
}

// Handle campaign deletion
if (isset($_GET['delete']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    try {
        $campaignId = intval($_GET['delete']);
        $stmt = $pdo->prepare("DELETE FROM campaigns WHERE id = ? AND ngo_id = ?");
        $stmt->execute([$campaignId, $ngoId]);
        log_activity($pdo, $ngoId, 'ngo', 'Campaign Deleted', "Deleted campaign ID: $campaignId");
        set_flash_message('success', 'Campaign deleted successfully');
        header('Location: manage-campaigns.php');
        exit;
    } catch (Exception $e) {
        error_log("Campaign deletion error: " . $e->getMessage());
        set_flash_message('error', 'Failed to delete campaign');
    }
}

// Fetch all campaigns
try {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM donations WHERE campaign_id = c.id) as donations_count,
               (SELECT SUM(amount) FROM donations WHERE campaign_id = c.id AND status = 'approved') as total_raised
        FROM campaigns c 
        WHERE c.ngo_id = ? 
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$ngoId]);
    $campaigns = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Error fetching campaigns: " . $e->getMessage());
    $campaigns = [];
}

$pageTitle = 'ImpactOne | Manage Campaigns';
$pageStyles = <<<'CSS'
    .campaign-card {
        transition: transform 0.2s ease;
    }
    .campaign-card:hover {
        transform: translateY(-2px);
    }
CSS;
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-0">Manage Campaigns</h2>
            <p class="text-muted mb-0 small">View and manage your donation campaigns</p>
        </div>
        <a href="create-campaign.php" class="btn btn-primary">
            <i class="bi bi-gift-fill me-2"></i>Create Campaign
        </a>
    </div>
    
    <?php if (empty($campaigns)): ?>
        <div class="card-custom p-5 text-center">
            <i class="bi bi-gift fs-1 text-muted mb-3"></i>
            <h5 class="fw-bold mb-2">No Campaigns Yet</h5>
            <p class="text-muted mb-4">Create your first campaign to start receiving donations</p>
            <a href="create-campaign.php" class="btn btn-primary">Create Campaign</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($campaigns as $campaign): ?>
                <div class="col-lg-6 col-xl-4">
                    <div class="card-custom campaign-card h-100">
                        <?php if ($campaign['image']): ?>
                            <img src="<?php echo htmlspecialchars(upload_url($campaign['image']), ENT_QUOTES, 'UTF-8'); ?>" 
                                 alt="<?php echo htmlspecialchars($campaign['title']); ?>" 
                                 class="card-img-top" style="height: 180px; object-fit: cover;">
                        <?php endif; ?>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($campaign['title']); ?></h6>
                                <?php
                                $statusClass = match($campaign['status']) {
                                    'active' => 'bg-success',
                                    'paused' => 'bg-warning',
                                    'completed' => 'bg-info',
                                    default => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($campaign['status']); ?></span>
                            </div>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-tag me-1"></i><?php echo htmlspecialchars($campaign['category']); ?>
                            </p>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>₹<?php echo number_format($campaign['total_raised'] ?: 0); ?> raised</span>
                                    <span>₹<?php echo number_format($campaign['goal_amount']); ?> goal</span>
                                </div>
                                <?php $percent = ($campaign['goal_amount'] > 0) ? (($campaign['total_raised'] ?: 0) / $campaign['goal_amount']) * 100 : 0; ?>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-success" style="width: <?php echo min($percent, 100); ?>%"></div>
                                </div>
                                <div class="text-muted small mt-1"><?php echo round($percent, 1); ?>% funded</div>
                            </div>
                            <div class="d-flex justify-content-between text-muted small mb-3">
                                <span><i class="bi bi-people-fill me-1"></i><?php echo $campaign['donations_count']; ?> donations</span>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="#" class="btn btn-sm btn-outline-primary flex-grow-1">
                                    <i class="bi bi-list-ul me-1"></i>Donors
                                </a>
                                <?php if ($campaign['status'] === 'active'): ?>
                                    <a href="manage-campaigns.php?toggle_status=<?php echo (int) $campaign['id']; ?>&amp;csrf_token=<?php echo urlencode(generate_csrf_token()); ?>" 
                                       class="btn btn-sm btn-outline-warning" title="Pause Campaign">
                                        <i class="bi bi-pause"></i>
                                    </a>
                                <?php elseif ($campaign['status'] === 'paused'): ?>
                                    <a href="manage-campaigns.php?toggle_status=<?php echo (int) $campaign['id']; ?>&amp;csrf_token=<?php echo urlencode(generate_csrf_token()); ?>" 
                                       class="btn btn-sm btn-outline-success" title="Activate Campaign">
                                        <i class="bi bi-play"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="manage-campaigns.php?delete=<?php echo (int) $campaign['id']; ?>&amp;csrf_token=<?php echo urlencode(generate_csrf_token()); ?>" 
                                   class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Are you sure you want to delete this campaign?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
