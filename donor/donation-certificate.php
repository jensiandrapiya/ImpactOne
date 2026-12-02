<?php
require_once __DIR__ . '/../config/app.php';
require_donor();

$receiptNo = isset($_GET['receipt']) ? sanitize_input($_GET['receipt']) : '';
$certificate = null;
if ($receiptNo !== '') {
    $stmt = $pdo->prepare("SELECT d.*, c.title AS campaign_title, n.org_name, u.name AS donor_name
        FROM donations d
        LEFT JOIN campaigns c ON c.id = d.campaign_id
        LEFT JOIN ngos n ON n.id = d.ngo_id
        JOIN users u ON u.id = d.donor_id
        WHERE d.donor_id = ? AND d.receipt_no = ? AND d.status = 'approved' LIMIT 1");
    $stmt->execute([$_SESSION['user_id'], $receiptNo]);
    $certificate = $stmt->fetch();
}
if (!$certificate) { header('Location: dashboard.php'); exit; }

$pageTitle = 'ImpactOne | Donation Certificate';
$pageStyles = <<<'CSS'
    .donation-certificate { min-height:650px; padding:4.5rem 3rem 3rem; border:14px double #4E3629; outline:2px solid #B97A57; outline-offset:-22px; background:#fffdf9; font-family:Georgia,serif; }
    .certificate-seal { width:92px; height:92px; display:inline-flex; align-items:center; justify-content:center; border-radius:50%; background:#B97A57; color:#fff; font-size:2.5rem; }
    .certificate-network { letter-spacing:.35rem; font-family:sans-serif; font-size:.85rem; }
    .certificate-title { color:#4E3629; font-size:clamp(2.4rem,5vw,4rem); }
    .certificate-name { color:#4E3629; font-size:clamp(2rem,4vw,3.2rem); border-bottom:1px solid #d8d2c9; }
    .certificate-copy { max-width:780px; font-family:sans-serif; font-size:1.15rem; line-height:1.7; }
    .certificate-meta { font-family:sans-serif; }
    @media print { .no-print,.sidebar,.navbar,header { display:none!important; } .main-content { margin:0!important;padding:0!important; } .donation-certificate { min-height:100vh;border-width:12px; } }
CSS;
include __DIR__ . '/../includes/dashboard-header.php'; ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print"><a href="dashboard.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a><button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-2"></i>Print Certificate</button></div>
    <section class="donation-certificate text-center mx-auto">
        <div class="certificate-seal mb-4"><i class="bi bi-award-fill"></i></div>
        <div class="certificate-network text-uppercase mb-4">ImpactOne Community Network</div>
        <h1 class="certificate-title fw-bold mb-4">Certificate of Appreciation</h1>
        <p class="mb-3 fs-5">This certificate is proudly presented to</p>
        <h2 class="certificate-name fw-bold d-inline-block px-5 pb-2 mb-4"><?php echo htmlspecialchars($certificate['donor_name']); ?></h2>
        <p class="certificate-copy mx-auto mb-5">for the verified <?php echo htmlspecialchars($certificate['donation_type']); ?> contribution to <strong><?php echo htmlspecialchars($certificate['campaign_title'] ?: 'ImpactOne'); ?></strong>, supporting the work of <strong><?php echo htmlspecialchars($certificate['org_name']); ?></strong>.</p>
        <div class="row certificate-meta mt-5 pt-4">
            <div class="col-md-4 mb-4"><div class="border-top pt-2 text-muted small">Donation Date</div><strong><?php echo date('M d, Y', strtotime($certificate['created_at'])); ?></strong></div>
            <div class="col-md-4 mb-4"><div class="border-top pt-2 text-muted small">Verified Contribution</div><strong><?php echo $certificate['donation_type'] === 'money' ? '&#8377;' . number_format($certificate['amount']) : 'In-kind donation'; ?></strong></div>
            <div class="col-md-4 mb-4"><div class="border-top pt-2 text-muted small">Certificate ID</div><strong><?php echo htmlspecialchars($certificate['receipt_no']); ?></strong><div class="small text-muted">ImpactOne Verified</div></div>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
