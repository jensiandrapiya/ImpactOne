<?php
/**
 * ImpactOne — Certificates Earned (volunteer/certificates.php)
 * Lists verified certificates issued after NGO attendance confirmation.
 */
require_once __DIR__ . '/../config/app.php';
require_volunteer();

$userId = $_SESSION['user_id'];
$certs = [];

try {
    $stmt = $pdo->prepare("SELECT cert.*, e.title AS event_title, n.org_name, u.name AS volunteer_name 
                          FROM certificates cert
                          JOIN events e ON cert.event_id = e.id
                          JOIN ngos n ON e.ngo_id = n.id
                          JOIN users u ON cert.volunteer_id = u.id
                          WHERE cert.volunteer_id = ?
                          ORDER BY cert.issued_at DESC");
    $stmt->execute([$userId]);
    $certs = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to load certificates: " . $e->getMessage());
}

$pageTitle = 'ImpactOne | My Certificates';
include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="card-custom p-4 bg-white mb-4">
    <h5 class="fw-bold text-brand-navy mb-4"><i class="bi bi-award-fill text-brand-orange me-2" style="color: #BC5434;"></i>My Work Certificates</h5>
    
    <?php if (count($certs) === 0): ?>
        <div class="text-center py-5">
            <i class="bi bi-award fs-1 text-muted mb-2"></i>
            <h6 class="text-muted fw-semibold">No Certificates Available</h6>
            <p class="text-muted small">Certificates are generated after the NGO confirms your attendance for a joined event.</p>
            <a href="available-events.php" class="btn btn-sm btn-primary mt-2">Browse Available Events</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($certs as $c): ?>
                <div class="col-md-6">
                    <div class="border rounded-4 p-4 d-flex flex-column h-100 bg-light">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold text-brand-navy mb-1"><?php echo htmlspecialchars($c['event_title']); ?></h6>
                                <span class="small text-muted d-block mb-2"><i class="bi bi-building me-1"></i><?php echo htmlspecialchars($c['org_name']); ?></span>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Verified</span>
                        </div>
                        
                        <!-- Mini Preview styling -->
                        <div class="border rounded-3 p-3 bg-white mb-3 text-center" style="font-family: serif;">
                            <span class="d-block small text-muted text-uppercase tracking-wider mb-2" style="font-size: 0.65rem;">Certificate of Appreciation</span>
                            <span class="d-block fw-bold text-dark fs-7" style="font-size: 0.9rem;"><?php echo htmlspecialchars($c['volunteer_name']); ?></span>
                            <span class="d-block text-muted" style="font-size: 0.65rem; font-family: sans-serif;">for completed service hours</span>
                        </div>
                        
                        <div class="mt-auto pt-3 border-top d-flex flex-wrap gap-2 align-items-center justify-content-between">
                            <div>
                                <span class="small text-muted d-block" style="font-size: 0.7rem;">CERTIFICATE ID:</span>
                                <span class="font-monospace text-muted d-block" style="font-size: 0.75rem;"><?php echo htmlspecialchars($c['certificate_id']); ?></span>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="certificate-view.php?certificate=<?php echo rawurlencode($c['certificate_id']); ?>" class="btn btn-sm btn-outline-navy rounded-pill px-3" 
                                        style="border: 1px solid #4E3629; color: #4E3629; font-size: 0.75rem;">
                                    View Premium
                                </a>
                                <a href="../certificate-verify.php?code=<?php echo urlencode($c['certificate_id']); ?>" target="_blank" class="btn btn-sm btn-brand-success text-white rounded-pill px-3" style="background-color: #B97A57; border: none; font-size: 0.75rem;">
                                    Public Link
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Premium Certificate Modal View -->
<div class="modal fade" id="certificateModal" tabindex="-1" aria-labelledby="certificateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close ms-auto shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 p-md-5">
                <!-- Inner Border Certificate Layout -->
                <div class="border border-5 p-4 text-center rounded-3 bg-white position-relative" style="border-color: #4E3629 !important; min-height: 480px; font-family: 'Georgia', serif;">
                    <!-- Badge Icon Overlay -->
                    <div class="d-flex justify-content-center mb-3">
                        <img src="../assets/images/logo.png" alt="Logo" width="50" height="50" onerror="this.src='https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=60&q=80'">
                    </div>
                    
                    <h2 class="fw-bold text-brand-navy mb-1" style="color: #4E3629; font-family: 'Georgia', serif; font-size: 1.85rem;">Certificate of Completion</h2>
                    <span class="text-muted d-block mb-4" style="font-size: 0.8rem; letter-spacing: 2px; text-uppercase; font-family: sans-serif;">ImpactOne Community Service Network</span>
                    
                    <p class="text-muted my-3" style="font-size: 0.95rem; font-style: italic;">This is proudly presented to</p>
                    <h3 class="fw-bold text-dark border-bottom d-inline-block px-5 pb-2 mb-4" id="certModalName" style="font-family: 'Georgia', serif;">Jane Doe</h3>
                    
                    <p class="text-muted mx-auto leading-relaxed" style="max-width: 550px; font-size: 0.95rem;">
                        for volunteering outstanding services during the community development drive titled <strong class="text-brand-navy" id="certModalEvent" style="font-family: sans-serif;">Mega Food Pack Drive</strong> organized by <strong class="text-brand-green" id="certModalNGO" style="font-family: sans-serif;">Robin Hood Army</strong>.
                    </p>
                    
                    <!-- Certificate Metadata footer -->
                    <div class="row mt-5 pt-4 align-items-end small" style="font-family: sans-serif;">
                        <div class="col-4">
                            <span class="border-top d-block pt-2 text-muted" style="font-size: 0.75rem;">Issue Date</span>
                            <strong id="certModalDate" class="text-brand-navy">July 12, 2026</strong>
                        </div>
                        <div class="col-4">
                            <span class="d-block text-muted" style="font-size: 0.65rem;">Certificate ID</span>
                            <div class="p-2 border rounded bg-light font-monospace text-truncate text-muted mx-auto" id="certModalHash" style="font-size: 0.65rem; max-width: 140px;"></div>
                        </div>
                        <div class="col-4">
                            <span class="border-top d-block pt-2 text-muted" style="font-size: 0.75rem;">ImpactOne Network</span>
                            <strong class="text-brand-green">Verified Ledger</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-center pb-4">
                <button type="button" class="btn btn-brand-navy rounded-pill px-4 text-white" onclick="window.print()" style="background-color: #4E3629; border: none;">
                    Print Certificate <i class="bi bi-printer ms-1"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function showCertificate(name, eventName, ngoName, date, hash) {
    document.getElementById('certModalName').innerText = name;
    document.getElementById('certModalEvent').innerText = eventName;
    document.getElementById('certModalNGO').innerText = ngoName;
    document.getElementById('certModalDate').innerText = date;
    document.getElementById('certModalHash').innerText = hash;
    
    // Launch Modal
    const certModal = new bootstrap.Modal(document.getElementById('certificateModal'));
    certModal.show();
}
</script>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
