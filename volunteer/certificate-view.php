<?php
require_once __DIR__ . '/../config/app.php';
require_volunteer();

$certificateId = trim($_GET['certificate'] ?? '');
$certificate = null;
if ($certificateId !== '') {
    $stmt = $pdo->prepare("SELECT cert.*, u.name AS volunteer_name, e.title AS event_title, e.event_date, n.org_name FROM certificates cert JOIN users u ON u.id = cert.volunteer_id JOIN events e ON e.id = cert.event_id JOIN ngos n ON n.id = e.ngo_id WHERE cert.certificate_id = ? AND cert.volunteer_id = ?");
    $stmt->execute([$certificateId, $_SESSION['user_id']]);
    $certificate = $stmt->fetch();
}
if (!$certificate) { http_response_code(404); set_flash_message('error', 'Certificate not found.'); header('Location: certificates.php'); exit; }

$pageTitle = 'ImpactOne | Certificate';
$pageStyles = '.certificate-paper { background:#fffdf8; border:12px double #4E3629; min-height:620px; padding:3.5rem 2.5rem; text-align:center; font-family:Georgia,serif; } .certificate-seal { width:78px;height:78px;border-radius:50%;background:#B97A57;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:2rem; } @media print { @page { size:A4 landscape; margin:12mm; } body * { visibility:hidden!important; } #certificatePaper,#certificatePaper * { visibility:visible!important; } #certificatePaper { position:fixed;inset:0;width:100%;border:none; } .no-print { display:none!important; } }';
include __DIR__ . '/../includes/dashboard-header.php';
?>
<div class="container-fluid py-4"><div class="d-flex justify-content-between mb-3 no-print"><a href="certificates.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a><button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> Print Certificate</button></div><div id="certificatePaper" class="certificate-paper shadow-sm"><div class="certificate-seal"><i class="bi bi-award-fill"></i></div><div class="text-uppercase text-muted small mt-3" style="letter-spacing:3px;font-family:Poppins,sans-serif">ImpactOne Community Service Network</div><h1 class="fw-bold mt-3" style="color:#4E3629">Certificate of Completion</h1><p class="text-muted mt-4 mb-2" style="font-family:Poppins,sans-serif">This certificate is proudly presented to</p><h2 class="fw-bold border-bottom d-inline-block px-5 pb-2"><?php echo htmlspecialchars($certificate['volunteer_name']); ?></h2><p class="mt-4 mx-auto" style="max-width:650px;font-family:Poppins,sans-serif">for verified volunteer service at <strong><?php echo htmlspecialchars($certificate['event_title']); ?></strong>, organized by <strong><?php echo htmlspecialchars($certificate['org_name']); ?></strong>.</p><div class="row mt-5 pt-3 small" style="font-family:Poppins,sans-serif"><div class="col-4"><div class="border-top pt-2 text-muted">Event Date</div><strong><?php echo date('M d, Y', strtotime($certificate['event_date'])); ?></strong></div><div class="col-4"><div class="border-top pt-2 text-muted">Service Hours</div><strong><?php echo (int) $certificate['hours_granted']; ?> hours</strong></div><div class="col-4"><div class="border-top pt-2 text-muted">Certificate ID</div><strong><?php echo htmlspecialchars($certificate['certificate_id']); ?></strong><br><small>Code: <?php echo htmlspecialchars($certificate['verification_code']); ?></small></div></div></div></div>
<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
