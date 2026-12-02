<?php
/**
 * Admin Donation & Financial Reports Module
 * Analytical breakdown of money & item contributions with CSV export.
 */
require_once __DIR__ . '/../config/app.php';
require_admin();

// Admins may perform the same final manual verification as the receiving NGO.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('error', 'Invalid security token. Please try again.');
    } else {
        $donationId = (int) ($_POST['donation_id'] ?? 0);
        $newStatus = ($_POST['action'] ?? '') === 'verify' ? 'approved' : (($_POST['action'] ?? '') === 'reject' ? 'rejected' : null);
        try {
            if (!$donationId || !$newStatus) {
                throw new RuntimeException('Invalid donation action.');
            }
            $pdo->beginTransaction();
            $check = $pdo->prepare("SELECT id, donor_id, receipt_no, campaign_id, donation_type, amount FROM donations WHERE id = ? AND status = 'pending'");
            $check->execute([$donationId]);
            $donation = $check->fetch();
            if (!$donation) {
                throw new RuntimeException('This donation has already been reviewed or is unavailable.');
            }
            $update = $pdo->prepare("UPDATE donations SET status = ?, verified_at = ?, verified_by = ?, rejection_reason = ? WHERE id = ? AND status = 'pending'");
            $update->execute([$newStatus, $newStatus === 'approved' ? date('Y-m-d H:i:s') : null, (int) $_SESSION['admin_id'], $newStatus === 'rejected' ? 'Rejected by admin after payment review.' : null, $donationId]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('The donation status could not be updated.');
            }
            if ($newStatus === 'approved' && $donation['campaign_id'] && $donation['donation_type'] === 'money') {
                $campaignUpdate = $pdo->prepare('UPDATE campaigns SET raised_amount = raised_amount + ? WHERE id = ?');
                $campaignUpdate->execute([$donation['amount'], $donation['campaign_id']]);
            }
            $notice = $pdo->prepare("INSERT INTO notifications (recipient_id, recipient_type, title, message) VALUES (?, 'user', ?, ?)");
            $notice->execute([$donation['donor_id'], $newStatus === 'approved' ? 'Donation Verified' : 'Donation Rejected', 'Your donation ' . $donation['receipt_no'] . ' was ' . ($newStatus === 'approved' ? 'verified' : 'rejected') . ' by ImpactOne.']);
            $pdo->commit();
            set_flash_message('success', 'Donation ' . ($newStatus === 'approved' ? 'verified' : 'rejected') . ' successfully.');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('Admin donation verification error: ' . $e->getMessage());
            set_flash_message('error', $e instanceof RuntimeException ? $e->getMessage() : 'Unable to update the donation right now.');
        }
    }
    header('Location: donation-reports.php');
    exit;
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="impactone_donations_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Receipt No', 'Donor Name', 'Donor Email', 'NGO Name', 'Campaign', 'Type', 'Amount (INR)', 'Payment Method', 'Transaction ID', 'Status', 'Date']);
    
    $stmt = $pdo->query("
        SELECT d.receipt_no, u.name as donor_name, u.email as donor_email, n.org_name as ngo_name, 
               c.title as campaign_title, d.donation_type, d.amount, d.payment_method, d.transaction_id, d.status, d.created_at
        FROM donations d
        JOIN users u ON d.donor_id = u.id
        JOIN ngos n ON d.ngo_id = n.id
        LEFT JOIN campaigns c ON d.campaign_id = c.id
        ORDER BY d.created_at DESC
    ");
    
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['receipt_no'],
            $row['donor_name'],
            $row['donor_email'],
            $row['ngo_name'],
            $row['campaign_title'] ?? 'Direct Support',
            $row['donation_type'],
            $row['amount'],
            $row['payment_method'],
            $row['transaction_id'] ?? 'N/A',
            $row['status'],
            $row['created_at']
        ]);
    }
    fclose($output);
    exit();
}

$pageTitle = 'ImpactOne | Donation Reports';

// Fetch all donations
$stmt = $pdo->query("
    SELECT d.*, u.name as donor_name, n.org_name as ngo_name, c.title as campaign_title
    FROM donations d
    JOIN users u ON d.donor_id = u.id
    JOIN ngos n ON d.ngo_id = n.id
    LEFT JOIN campaigns c ON d.campaign_id = c.id
    ORDER BY d.created_at DESC
");
$donations = $stmt->fetchAll();

// Aggregates
$totalAmount = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status = 'approved'")->fetchColumn();
$monetaryCount = $pdo->query("SELECT COUNT(*) FROM donations WHERE donation_type = 'money'")->fetchColumn();
$itemCount = $pdo->query("SELECT COUNT(*) FROM donations WHERE donation_type != 'money'")->fetchColumn();

include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="row g-4 mb-4">
    <div class="col-12 col-md-4">
        <div class="card-custom p-3 text-center">
            <div class="text-muted small fw-semibold text-uppercase">Total Funds Raised</div>
            <div class="h3 fw-bold text-success mt-1 mb-0">₹<?php echo number_format($totalAmount, 2); ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card-custom p-3 text-center">
            <div class="text-muted small fw-semibold text-uppercase">Monetary Transactions</div>
            <div class="h3 fw-bold text-brand-navy mt-1 mb-0"><?php echo number_format($monetaryCount); ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card-custom p-3 text-center">
            <div class="text-muted small fw-semibold text-uppercase">Item Contributions</div>
            <div class="h3 fw-bold text-warning mt-1 mb-0"><?php echo number_format($itemCount); ?></div>
        </div>
    </div>
</div>

<div class="card-custom p-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-brand-navy">Financial Audit & Donation Ledger</h4>
            <p class="text-muted small mb-0">Complete transaction history across all campaigns and NGOs.</p>
        </div>
        <a href="?export=csv" class="btn btn-brand-success rounded-pill">
            <i class="bi bi-file-earmark-arrow-down me-1"></i> Export CSV Report
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Receipt No</th>
                    <th>Donor</th>
                    <th>NGO / Campaign</th>
                    <th>Type</th>
                    <th>Amount / Details</th>
                    <th>Method</th>
                    <th>Transaction ID</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($donations)): ?>
                    <tr>
                        <td colspan="10" class="text-center py-4 text-muted">No donation records found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($donations as $d): ?>
                        <tr>
                            <td><span class="badge bg-light text-dark font-monospace"><?php echo htmlspecialchars($d['receipt_no']); ?></span></td>
                            <td><strong><?php echo htmlspecialchars($d['donor_name']); ?></strong></td>
                            <td>
                                <div><?php echo htmlspecialchars($d['ngo_name']); ?></div>
                                <div class="small text-muted"><?php echo htmlspecialchars($d['campaign_title'] ?? 'Direct NGO Support'); ?></div>
                            </td>
                            <td><span class="badge bg-info text-dark text-capitalize"><?php echo htmlspecialchars($d['donation_type']); ?></span></td>
                            <td>
                                <?php if ($d['amount'] > 0): ?>
                                    <strong class="text-success">₹<?php echo number_format($d['amount'], 2); ?></strong>
                                <?php else: ?>
                                    <span class="small text-muted"><?php echo htmlspecialchars($d['details'] ?? 'Item Donation'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="small fw-semibold text-capitalize"><?php echo htmlspecialchars(str_replace('_', ' ', $d['payment_method'])); ?></span></td>
                            <td><?php if ($d['transaction_id']): ?><code class="small"><?php echo htmlspecialchars($d['transaction_id']); ?></code><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
                            <td><span class="badge bg-<?php echo $d['status'] === 'approved' ? 'success' : ($d['status'] === 'rejected' ? 'danger' : 'warning text-dark'); ?>"><?php echo $d['status'] === 'approved' ? 'Verified' : ucfirst($d['status']); ?></span></td>
                            <td><span class="small text-muted"><?php echo date('M d, Y', strtotime($d['created_at'])); ?></span></td>
                            <td><?php if ($d['status'] === 'pending'): ?><form method="post" class="d-flex gap-1"><?php csrf_field(); ?><input type="hidden" name="donation_id" value="<?php echo (int) $d['id']; ?>"><button name="action" value="verify" class="btn btn-sm btn-success">Verify</button><button name="action" value="reject" class="btn btn-sm btn-outline-danger">Reject</button></form><?php else: ?><span class="text-muted small">Reviewed</span><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
