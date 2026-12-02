<?php
/**
 * ImpactOne — NGO Donation Management
 * Review and approve donations received by the logged-in NGO.
 */
require_once __DIR__ . '/../config/app.php';
require_ngo();

$ngoId = (int) $_SESSION['ngo_id'];
$statusFilter = $_GET['status'] ?? 'pending';
$allowedStatuses = ['pending', 'approved', 'rejected', 'all'];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'pending';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('error', 'Invalid security token. Please try again.');
    } else {
        $donationId = (int) ($_POST['donation_id'] ?? 0);
        $action = $_POST['action'];
        $newStatus = $action === 'approve' ? 'approved' : ($action === 'reject' ? 'rejected' : null);

        if (!$donationId || !$newStatus) {
            set_flash_message('error', 'Invalid donation action.');
        } else {
            try {
                // The NGO can only change a pending donation assigned to it.
                $donationStmt = $pdo->prepare('SELECT id, donor_id, receipt_no, campaign_id, donation_type, amount, payment_method, transaction_id FROM donations WHERE id = ? AND ngo_id = ? AND status = \'pending\'');
                $donationStmt->execute([$donationId, $ngoId]);
                $donation = $donationStmt->fetch();

                if (!$donation) {
                    set_flash_message('error', 'This donation is unavailable or has already been reviewed.');
                } else {
                    $pdo->beginTransaction();
                    $update = $pdo->prepare('UPDATE donations SET status = ?, verified_at = ?, verified_by = ?, rejection_reason = ? WHERE id = ? AND ngo_id = ? AND status = \'pending\'');
                    $update->execute([
                        $newStatus,
                        $newStatus === 'approved' ? date('Y-m-d H:i:s') : null,
                        $newStatus === 'approved' ? $ngoId : null,
                        $newStatus === 'rejected' ? 'Rejected by NGO after payment review.' : null,
                        $donationId,
                        $ngoId
                    ]);

                    if ($update->rowCount() !== 1) {
                        $pdo->rollBack();
                        set_flash_message('error', 'The donation status could not be updated. Please refresh and try again.');
                    } else {
                        // Pending UPI (and other pending) donations never affect campaign totals.
                        // Increment exactly once, only when this pending donation is approved.
                        if ($newStatus === 'approved' && $donation['campaign_id'] && $donation['donation_type'] === 'money') {
                            $campaignUpdate = $pdo->prepare('UPDATE campaigns SET raised_amount = raised_amount + ? WHERE id = ?');
                            $campaignUpdate->execute([$donation['amount'], $donation['campaign_id']]);
                        }
                        $pdo->commit();
                        $title = $newStatus === 'approved' ? 'Donation Approved' : 'Donation Rejected';
                        $message = $newStatus === 'approved'
                            ? 'Your donation ' . $donation['receipt_no'] . ' has been approved. Your official receipt or certificate is ready.'
                            : 'Your donation ' . $donation['receipt_no'] . ' was not approved. Please contact the NGO for more information.';
                        $notification = $pdo->prepare('INSERT INTO notifications (recipient_id, recipient_type, title, message) VALUES (?, \'user\', ?, ?)');
                        $notification->execute([$donation['donor_id'], $title, $message]);

                        log_activity($pdo, $ngoId, 'ngo', 'Donation ' . ucfirst($newStatus), 'Donation receipt: ' . $donation['receipt_no']);
                        set_flash_message('success', 'Donation ' . ($newStatus === 'approved' ? 'verified' : 'rejected') . ' successfully. The donor has been notified.');
                    }
                }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Donation management error: ' . $e->getMessage());
                set_flash_message('error', 'Unable to update the donation right now.');
            }
        }
    }
    header('Location: manage-donations.php?status=' . rawurlencode($statusFilter));
    exit;
}

try {
    $sql = "SELECT d.*, u.name AS donor_name, u.email AS donor_email, c.title AS campaign_title
            FROM donations d
            JOIN users u ON u.id = d.donor_id
            LEFT JOIN campaigns c ON c.id = d.campaign_id
            WHERE d.ngo_id = ?";
    $params = [$ngoId];
    if ($statusFilter !== 'all') {
        $sql .= ' AND d.status = ?';
        $params[] = $statusFilter;
    }
    $sql .= ' ORDER BY CASE WHEN d.status = \'pending\' THEN 0 ELSE 1 END, d.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $donations = $stmt->fetchAll();

    $countStmt = $pdo->prepare("SELECT status, COUNT(*) AS total FROM donations WHERE ngo_id = ? GROUP BY status");
    $countStmt->execute([$ngoId]);
    $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
    foreach ($countStmt->fetchAll() as $count) {
        $counts[$count['status']] = (int) $count['total'];
    }
} catch (Exception $e) {
    error_log('Donation list error: ' . $e->getMessage());
    $donations = [];
    $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
}

$pageTitle = 'ImpactOne | Manage Donations';
$activePage = 'manage-donations.php';
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-0">Manage Donations</h2>
            <p class="text-muted mb-0 small">Review donations sent to your NGO and notify donors of the result</p>
        </div>
        <select class="form-select" style="width: 190px;" onchange="location.href='manage-donations.php?status=' + this.value">
            <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending (<?php echo $counts['pending']; ?>)</option>
            <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved (<?php echo $counts['approved']; ?>)</option>
            <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected (<?php echo $counts['rejected']; ?>)</option>
            <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Donations</option>
        </select>
    </div>

    <?php if (empty($donations)): ?>
        <div class="card-custom p-5 text-center">
            <i class="bi bi-inbox fs-1 text-muted mb-3"></i>
            <h5 class="fw-bold mb-2">No <?php echo $statusFilter === 'all' ? '' : ucfirst($statusFilter) . ' '; ?>Donations</h5>
            <p class="text-muted mb-0">Donations sent to your NGO will appear here for review.</p>
        </div>
    <?php else: ?>
        <div class="card-custom">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Receipt No.</th><th>Donor</th><th>Campaign</th><th>Donation</th><th>Method / Reference</th><th>Submitted</th><th>Status</th><th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($donations as $donation): ?>
                            <tr>
                                <td><code class="small"><?php echo htmlspecialchars($donation['receipt_no']); ?></code></td>
                                <td><div class="fw-medium"><?php echo htmlspecialchars($donation['donor_name']); ?></div><small class="text-muted"><?php echo htmlspecialchars($donation['donor_email']); ?></small></td>
                                <td><?php echo htmlspecialchars($donation['campaign_title'] ?: 'Direct Donation'); ?></td>
                                <td>
                                    <div class="fw-medium"><?php echo ucfirst(str_replace('_', ' ', $donation['donation_type'])); ?></div>
                                    <?php if ($donation['donation_type'] === 'money'): ?>
                                        <small>₹<?php echo number_format((float) $donation['amount']); ?></small>
                                    <?php else: ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($donation['details'] ?: 'Item details not provided'); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><div class="text-capitalize small fw-semibold"><?php echo htmlspecialchars(str_replace('_', ' ', $donation['payment_method'])); ?></div><?php if ($donation['transaction_id']): ?><code class="small"><?php echo htmlspecialchars($donation['transaction_id']); ?></code><?php endif; ?></td>
                                <td class="text-muted small"><?php echo date('M d, Y', strtotime($donation['created_at'])); ?></td>
                                <td><span class="badge bg-<?php echo $donation['status'] === 'approved' ? 'success' : ($donation['status'] === 'rejected' ? 'danger' : 'warning text-dark'); ?>"><?php echo $donation['status'] === 'approved' ? 'Verified' : ucfirst($donation['status']); ?></span></td>
                                <td class="text-end">
                                    <?php if ($donation['status'] === 'pending'): ?>
                                        <form method="post" class="d-inline">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="donation_id" value="<?php echo (int) $donation['id']; ?>">
                                            <button name="action" value="approve" class="btn btn-sm btn-success" onclick="return confirm('Verify this donation after checking the payment details?');"><i class="bi bi-check-lg"></i> Verify</button>
                                            <button name="action" value="reject" class="btn btn-sm btn-outline-danger ms-1" onclick="return confirm('Reject this donation?');"><i class="bi bi-x-lg"></i> Reject</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">Reviewed</span>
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
