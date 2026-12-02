<?php
/**
 * ImpactOne — Campaign Details (campaign-details.php)
 * Displays funding details, material needs list, NGO details, and list of recent donors.
 */
require_once __DIR__ . '/config/app.php';

$campaignId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch campaign details
try {
    $stmt = $pdo->prepare("SELECT c.*, n.org_name, n.logo AS ngo_logo, n.city AS ngo_city, n.description AS ngo_desc 
                          FROM campaigns c
                          JOIN ngos n ON c.ngo_id = n.id
                          WHERE c.id = ?");
    $campaign = null;
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch();
} catch (Exception $e) {
    $campaign = null;
}

if (!$campaign) {
    set_flash_message('error', 'Campaign not found.');
    redirect('campaigns.php');
}

// Fetch recent donations
$recentDonations = [];
try {
    $stmt = $pdo->prepare("SELECT d.*, u.name AS donor_name 
                          FROM donations d
                          JOIN users u ON d.donor_id = u.id
                          WHERE d.campaign_id = ? AND d.status = 'approved'
                          ORDER BY d.created_at DESC
                          LIMIT 5");
    $stmt->execute([$campaignId]);
    $recentDonations = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to load donations: " . $e->getMessage());
}

// Fetch total donation count and unique donor count for transparency
$totalDonationsCount = 0;
$uniqueDonorsCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*), COUNT(DISTINCT donor_id) FROM donations WHERE campaign_id = ? AND status = 'approved'");
    $stmt->execute([$campaignId]);
    $counts = $stmt->fetch(PDO::FETCH_NUM);
    if ($counts) {
        $totalDonationsCount = (int)$counts[0];
        $uniqueDonorsCount = (int)$counts[1];
    }
} catch (Exception $e) {
    error_log("Failed to load campaign counts: " . $e->getMessage());
}

$goalAmount = (float)$campaign['goal_amount'];
$raisedAmount = (float)$campaign['raised_amount'];
$percentRaised = $goalAmount > 0 ? round(($raisedAmount / $goalAmount) * 100) : 100;
$percentRaised = min(100, $percentRaised);

$pageTitle = "ImpactOne | " . $campaign['title'];
$pageStyles = <<<'CSS'
    .detail-layout { position: relative; }
    .campaign-star-orbit {
        position: absolute;
        top: 21rem;
        left: 27rem;
        display: grid;
        place-items: center;
        width: 106px;
        height: 106px;
        border: 1px solid rgba(188, 84, 52, 0.28);
        border-radius: 50%;
        color: #FFF7ED;
        background: radial-gradient(circle at 32% 25%, rgba(255,255,255,.56), transparent 9%), linear-gradient(145deg, #E39A6E, #BC5434 48%, #4E3629);
        box-shadow: inset -12px -13px 18px rgba(44,30,23,.3), inset 7px 7px 13px rgba(255,255,255,.17), 0 18px 28px rgba(78,54,41,.2);
        animation: donationStarFloat 5.5s ease-in-out infinite;
        pointer-events: none;
    }
    .campaign-star-orbit::before, .campaign-star-orbit::after { content: ''; position: absolute; border: 1px solid rgba(188,84,52,.3); border-radius: 50%; }
    .campaign-star-orbit::before { inset: -16px 12px; transform: rotate(48deg); }
    .campaign-star-orbit::after { inset: 12px -16px; transform: rotate(-40deg); }
    .campaign-star-orbit i { z-index: 1; font-size: 3rem; filter: drop-shadow(0 4px 3px rgba(44,30,23,.28)); }
    @keyframes donationStarFloat { 0%,100% { transform: translateY(0) rotate(-5deg); } 50% { transform: translateY(-10px) rotate(5deg); } }
    @media (max-width: 1399.98px) { .campaign-star-orbit { display: none; } }
    @media (prefers-reduced-motion: reduce) { .campaign-star-orbit { animation: none; } }
CSS;
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5 mt-5 detail-layout">
    <div class="campaign-star-orbit" aria-hidden="true"><i class="bi bi-star-fill"></i></div>
    <div class="row g-4 mt-3">
        <!-- Main Details Section -->
        <div class="col-lg-8">
            <!-- Campaign banner and info -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" style="background: var(--color-white);">
                <img src="<?php echo htmlspecialchars(upload_url($campaign['image'] ?? 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=800&q=80'), ENT_QUOTES, 'UTF-8'); ?>" 
                     alt="Campaign Banner" style="width: 100%; height: 350px; object-fit: cover;">
                <div class="card-body p-4 p-md-5">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1.5 fs-7" style="color: #BC5434 !important;">
                            <i class="bi bi-tag-fill me-1"></i><?php echo htmlspecialchars($campaign['category']); ?>
                        </span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1.5 fs-7">
                            <i class="bi bi-building me-1"></i><?php echo htmlspecialchars($campaign['org_name']); ?>
                        </span>
                    </div>

                    <h2 class="fw-bold text-brand-navy mb-4" style="color: #4E3629;"><?php echo htmlspecialchars($campaign['title']); ?></h2>
                    
                    <h5 class="fw-bold text-brand-navy mb-3"><i class="bi bi-file-earmark-text me-2 text-brand-orange" style="color: #BC5434;"></i>Campaign Mission</h5>
                    <p class="text-muted leading-relaxed mb-0" style="white-space: pre-wrap; font-size: 0.95rem;"><?php echo htmlspecialchars($campaign['description']); ?></p>
                </div>
            </div>

            <!-- Material Needs -->
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4" style="background: var(--color-white);">
                <h5 class="fw-bold text-brand-navy mb-3"><i class="bi bi-box-seam me-2 text-brand-orange" style="color: #BC5434;"></i>Donation Types Welcomed</h5>
                <p class="text-muted small mb-4">Apart from monetary donations, we also accept the following physical items for local packaging and distribution:</p>
                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <div class="border rounded-3 p-3 text-center">
                            <i class="bi bi-cash-coin fs-3 text-brand-orange mb-2" style="color: #BC5434;"></i>
                            <h6 class="fw-semibold mb-0 small">Money Support</h6>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="border rounded-3 p-3 text-center">
                            <i class="bi bi-apple fs-3 text-brand-orange mb-2" style="color: #BC5434;"></i>
                            <h6 class="fw-semibold mb-0 small">Food & Ration</h6>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="border rounded-3 p-3 text-center">
                            <i class="bi bi-book fs-3 text-brand-orange mb-2" style="color: #BC5434;"></i>
                            <h6 class="fw-semibold mb-0 small">Books & Kits</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Actions Panel -->
        <div class="col-lg-4">
            <!-- Donation stats card -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" style="background: var(--color-white);">
                <h5 class="fw-bold text-brand-navy mb-3 text-center">Funding & Spent Progress</h5>
                
                <div class="my-4 text-center">
                    <h3 class="fw-bold text-brand-orange mb-1" style="color: #BC5434;">₹<?php echo number_format($raisedAmount, 2); ?></h3>
                    <p class="small text-muted mb-3">raised of ₹<?php echo number_format($goalAmount, 0); ?> target</p>
                    
                    <div class="progress rounded-pill mb-3" style="height: 10px; background-color: #e9ecef;">
                        <div class="progress-bar rounded-pill" role="progressbar" style="width: <?php echo $percentRaised; ?>%; background-color: #BC5434;" aria-valuenow="<?php echo $percentRaised; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    
                    <span class="badge bg-warning-subtle text-brand-orange rounded-pill px-3 py-2 small fw-semibold" style="color: #BC5434 !important;">
                        <?php echo $percentRaised; ?>% Funded
                    </span>
                </div>

                <div class="border-top pt-4">
                    <h6 class="fw-bold text-brand-navy mb-3"><i class="bi bi-shield-fill-check text-brand-green me-2" style="color: #B97A57;"></i>Transparency Audits</h6>
                    <div class="row g-3 small mb-4">
                        <div class="col-6 border-end">
                            <span class="text-muted d-block" style="font-size: 0.75rem;">Donations</span>
                            <strong class="text-brand-navy"><?php echo $totalDonationsCount; ?></strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block" style="font-size: 0.75rem;">Total Donors</span>
                            <strong class="text-brand-navy"><?php echo $uniqueDonorsCount; ?></strong>
                        </div>
                        <div class="col-6 border-top border-end pt-3">
                            <span class="text-muted d-block" style="font-size: 0.75rem;">Amount Used</span>
                            <strong class="text-success">₹<?php echo number_format((float)($campaign['amount_used'] ?? 0), 2); ?></strong>
                        </div>
                        <div class="col-6 border-top pt-3">
                            <span class="text-muted d-block" style="font-size: 0.75rem;">Unspent Balance</span>
                            <strong class="text-brand-navy">₹<?php echo number_format(max(0, $raisedAmount - (float)($campaign['amount_used'] ?? 0)), 2); ?></strong>
                        </div>
                        <div class="col-12 border-top pt-3 text-center">
                            <span class="text-muted d-block" style="font-size: 0.75rem;">Remaining to Raise Target</span>
                            <strong class="text-brand-orange">₹<?php echo number_format(max(0, $goalAmount - $raisedAmount), 2); ?></strong>
                        </div>
                    </div>

                    <?php if (!is_user_logged_in() || get_user_role() !== 'donor'): ?>
                        <p class="small text-muted mb-3 text-center">Log in as a donor to back this campaign and download instant receipts.</p>
                        <a href="login.php?role=donor&redirect=campaign-details.php?id=<?php echo $campaignId; ?>" class="btn btn-brand-orange py-2.5 w-100 rounded-pill text-white fw-bold" style="background-color: #BC5434; border: none;">
                            Login & Donate <i class="bi text-white bi-box-arrow-in-right ms-1"></i>
                        </a>
                    <?php else: ?>
                        <a href="donor/donate-now.php?campaign_id=<?php echo $campaignId; ?>" class="btn btn-brand-orange py-2.5 w-100 rounded-pill text-white fw-bold" style="background-color: #BC5434; border: none;">
                            Back Campaign Now <i class="bi text-white bi-heart-fill ms-1"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Donors Ticker -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" style="background: var(--color-white);">
                <h5 class="fw-bold text-brand-navy mb-3" style="font-size: 1rem;"><i class="bi bi-clock-history text-muted me-2"></i>Recent Donors</h5>
                <?php if (count($recentDonations) === 0): ?>
                    <p class="small text-muted mb-0">Be the first to back this campaign!</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($recentDonations as $don): ?>
                            <div class="d-flex align-items-center justify-content-between border-bottom pb-2">
                                <div>
                                    <h6 class="fw-semibold text-brand-navy mb-0 small"><?php echo htmlspecialchars($don['donor_name']); ?></h6>
                                    <span class="text-muted" style="font-size: 0.75rem;"><?php echo date('M d, Y', strtotime($don['created_at'])); ?></span>
                                </div>
                                <span class="fw-bold text-brand-orange small" style="color: #BC5434;">
                                    <?php echo $don['donation_type'] === 'money' ? '₹' . number_format($don['amount'], 0) : ucfirst(str_replace('_', ' ', $don['donation_type'])); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- NGO Information -->
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: var(--color-white);">
                <h5 class="fw-bold text-brand-navy mb-3" style="color: #4E3629;">NGO Organizer</h5>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="<?php echo htmlspecialchars($campaign['ngo_logo'] ?? 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=150&q=80'); ?>" 
                         alt="NGO Logo" class="rounded-3 border" style="width: 60px; height: 60px; object-fit: cover;">
                    <div>
                        <h6 class="fw-bold text-brand-navy mb-0"><?php echo htmlspecialchars($campaign['org_name']); ?></h6>
                        <span class="small text-muted"><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($campaign['ngo_city']); ?></span>
                    </div>
                </div>
                <p class="small text-muted mb-4"><?php echo htmlspecialchars(substr($campaign['ngo_desc'], 0, 120)) . '...'; ?></p>
                <a href="ngo-details.php?id=<?php echo $campaign['ngo_id']; ?>" class="btn btn-sm btn-outline-navy w-100 rounded-pill fw-semibold" style="border: 1px solid #4E3629; color: #4E3629;">
                    View NGO Profile
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
