<?php
/** Academic-only UPI confirmation. It never contacts a payment provider. */
require_once __DIR__ . '/../config/app.php';
require_donor();
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$draft = $_SESSION['upi_drafts'][$token] ?? null;
if (!$draft || $draft['donor_id'] !== (int) $_SESSION['user_id'] || $draft['created_at'] < time() - 1800) {
    set_flash_message('error', 'This payment simulation has expired. Please start again.'); redirect('donor/donate-now.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) { set_flash_message('error', 'Invalid security token.'); }
    else {
        try {
            $pdo->beginTransaction();
            do { $transactionId = 'IMPUPI-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))); $check = $pdo->prepare('SELECT id FROM donations WHERE transaction_id = ?'); $check->execute([$transactionId]); } while ($check->fetch());
            $receiptNo = 'IMP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $insert = $pdo->prepare("INSERT INTO donations (donor_id, ngo_id, campaign_id, receipt_no, donation_type, amount, payment_method, transaction_id, details, status) VALUES (?, ?, ?, ?, 'money', ?, 'UPI_SIMULATION', ?, ?, 'pending')");
            $insert->execute([$draft['donor_id'], $draft['ngo_id'], $draft['campaign_id'], $receiptNo, $draft['amount'], $transactionId, $draft['message']]);
            notify_user($pdo, $draft['donor_id'], 'user', 'UPI Simulation Submitted', 'Your demo transaction ' . $transactionId . ' is pending NGO review. No money was transferred.');
            notify_user($pdo, $draft['ngo_id'], 'ngo', 'New UPI Simulation', 'Demo donation ' . $receiptNo . ' is awaiting review.');
            $pdo->commit(); unset($_SESSION['upi_drafts'][$token]);
            set_flash_message('success', 'UPI payment simulated. Your donation is pending NGO review.');
            header('Location: receipts.php?receipt=' . rawurlencode($receiptNo)); exit;
        } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('UPI simulation: ' . $e->getMessage()); set_flash_message('error', 'Simulation could not be completed. Please try again.'); }
    }
}
$pageTitle = 'ImpactOne | UPI Simulation'; include __DIR__ . '/../includes/dashboard-header.php';
?>
<div class="container-fluid py-4"><div class="row justify-content-center"><div class="col-md-7 col-lg-5"><div class="card-custom p-4 p-md-5 text-center"><i class="bi bi-phone-fill text-brand-green fs-1"></i><h2 class="h4 fw-bold mt-3">UPI Payment Simulation</h2><div class="alert alert-warning text-start small">Academic Demo — No real money will be transferred. Do not enter a UPI PIN, OTP, card, or bank details.</div><div class="bg-light rounded-4 p-3 text-start mb-4"><div class="small text-muted">UPI ID</div><strong><?php echo htmlspecialchars(UPI_ID); ?></strong><div class="small text-muted mt-3">Amount</div><strong class="fs-4">₹<?php echo number_format((float) $draft['amount'], 2); ?></strong></div><form method="post"><?php csrf_field(); ?><input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>"><button class="btn btn-success w-100 py-2"><i class="bi bi-check-circle me-2"></i>Simulate Payment</button></form><a class="btn btn-link mt-2" href="donate-now.php">Cancel</a></div></div></div></div>
<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
