<?php
/**
 * Admin Campaign Moderation & Management
 */
require_once __DIR__ . '/../config/app.php';
require_admin();

$pageTitle = 'ImpactOne | Campaign Management';

// Action handling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $campaignId = intval($_POST['campaign_id']);
        
        if ($_POST['action'] === 'toggle_status') {
            $status = $_POST['status'];
            $stmt = $pdo->prepare("UPDATE campaigns SET status = ? WHERE id = ?");
            $stmt->execute([$status, $campaignId]);
            set_flash_message('success', "Campaign status changed to {$status}.");
        } elseif ($_POST['action'] === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM campaigns WHERE id = ?");
            $stmt->execute([$campaignId]);
            set_flash_message('success', "Campaign deleted successfully.");
        }
        header("Location: " . BASE_URL . "/admin/campaign-management.php");
        exit();
    }
}

// Fetch all campaigns
$stmt = $pdo->query("
    SELECT c.*, n.org_name 
    FROM campaigns c 
    JOIN ngos n ON c.ngo_id = n.id 
    ORDER BY c.created_at DESC
");
$campaigns = $stmt->fetchAll();

include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="card-custom p-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-brand-navy">Campaign Moderation</h4>
            <p class="text-muted small mb-0">Review target goals, funds raised, and status of NGO donation campaigns.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Campaign Title</th>
                    <th>NGO</th>
                    <th>Goal vs Raised</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($campaigns)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No campaigns listed.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($campaigns as $c): ?>
                        <?php $percent = $c['goal_amount'] > 0 ? min(100, round(($c['raised_amount'] / $c['goal_amount']) * 100)) : 0; ?>
                        <tr>
                            <td>
                                <strong class="text-dark d-block"><?php echo htmlspecialchars($c['title']); ?></strong>
                                <span class="badge bg-light text-dark"><?php echo htmlspecialchars($c['category']); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($c['org_name']); ?></td>
                            <td style="min-width: 180px;">
                                <div class="d-flex justify-content-between small fw-bold mb-1">
                                    <span>₹<?php echo number_format($c['raised_amount']); ?></span>
                                    <span class="text-muted">₹<?php echo number_format($c['goal_amount']); ?></span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-success" style="width: <?php echo $percent; ?>%;"></div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-info text-dark text-capitalize"><?php echo htmlspecialchars($c['donation_type']); ?></span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $c['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($c['status']); ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="" class="d-inline">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="campaign_id" value="<?php echo $c['id']; ?>">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="status" value="<?php echo $c['status'] === 'active' ? 'paused' : 'active'; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-<?php echo $c['status'] === 'active' ? 'warning' : 'success'; ?> rounded-pill">
                                        <?php echo $c['status'] === 'active' ? 'Pause' : 'Activate'; ?>
                                    </button>
                                </form>
                                <form method="POST" action="" class="d-inline" onsubmit="return confirm('Delete campaign?');">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="campaign_id" value="<?php echo $c['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
