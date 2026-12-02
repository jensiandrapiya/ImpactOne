<?php
/**
 * ImpactOne - NGO Profile Details (ngo-details.php)
 * Displays NGO profile description, active campaigns, upcoming events, and reviews.
 */
require_once __DIR__ . '/config/app.php';

$ngo_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch NGO details from database
$stmt = $pdo->prepare("SELECT * FROM ngos WHERE id = ? AND verification_status = 'verified'");
$stmt->execute([$ngo_id]);
$ngo = $stmt->fetch();

if (!$ngo) {
    set_flash_message('error', 'NGO not found or not verified.');
    redirect('ngo-list.php');
}

// Only users with a completed platform interaction may review this NGO.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_review') {
    if (!is_user_logged_in() || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('error', 'Please sign in and complete the security check before submitting a review.');
    } else {
        $userId = (int) $_SESSION['user_id']; $rating = (int) ($_POST['rating'] ?? 0); $reviewText = trim($_POST['review_text'] ?? '');
        $eligible = $pdo->prepare("SELECT 1 FROM donations WHERE donor_id = ? AND ngo_id = ? AND status = 'approved' UNION SELECT 1 FROM event_applications ea JOIN events e ON e.id = ea.event_id WHERE ea.volunteer_id = ? AND e.ngo_id = ? AND ea.status = 'attended' LIMIT 1");
        $eligible->execute([$userId, $ngo_id, $userId, $ngo_id]);
        $duplicate = $pdo->prepare('SELECT id FROM reviews WHERE user_id = ? AND ngo_id = ? LIMIT 1'); $duplicate->execute([$userId, $ngo_id]);
        if (!$eligible->fetch()) set_flash_message('error', 'Reviews are available after an approved donation or completed volunteer event.');
        elseif ($rating < 1 || $rating > 5 || mb_strlen($reviewText) < 10 || mb_strlen($reviewText) > 1000) set_flash_message('error', 'Use a rating from 1–5 and a review between 10 and 1000 characters.');
        elseif ($duplicate->fetch()) set_flash_message('error', 'You have already reviewed this NGO.');
        else { $insert = $pdo->prepare('INSERT INTO reviews (user_id, ngo_id, rating, review_text) VALUES (?, ?, ?, ?)'); $insert->execute([$userId, $ngo_id, $rating, $reviewText]); set_flash_message('success', 'Thank you for sharing your review.'); }
    }
    header('Location: ngo-details.php?id=' . $ngo_id . '#reviews'); exit;
}

// Fetch dynamic active campaigns for this NGO
$stmt = $pdo->prepare("SELECT * FROM campaigns WHERE ngo_id = ? AND status = 'active' ORDER BY id DESC");
$stmt->execute([$ngo_id]);
$ngo_campaigns = $stmt->fetchAll();

// Fetch dynamic upcoming events for this NGO
$stmt = $pdo->prepare("SELECT * FROM events WHERE ngo_id = ? AND status = 'approved' ORDER BY event_date ASC");
$stmt->execute([$ngo_id]);
$ngo_events = $stmt->fetchAll();

$trustMetrics = get_ngo_trust_metrics($pdo, $ngo_id);
$pdo->prepare('UPDATE ngos SET impact_score = ? WHERE id = ?')->execute([$trustMetrics['score'], $ngo_id]);
$reviewsStmt = $pdo->prepare('SELECT r.*, u.name AS author, u.role FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.ngo_id = ? ORDER BY r.created_at DESC');
$reviewsStmt->execute([$ngo_id]); $reviews = $reviewsStmt->fetchAll();

$pageTitle = "ImpactOne | " . $ngo['org_name'];
$pageStyles = <<<'CSS'
        body {
            background-color: var(--color-bg-light);
        }
        .profile-banner {
            background: linear-gradient(135deg, #4E3629 0%, #FFFFFF 100%);
            color: var(--color-white);
            padding: 6.5rem 0 3rem 0;
            border-bottom-left-radius: 2rem;
            border-bottom-right-radius: 2rem;
            position: relative;
        }
        .profile-bg-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(circle at 80% 20%, rgba(185, 122, 87, 0.1) 0%, transparent 45%);
            z-index: 0;
        }
        .logo-box {
            width: 120px;
            height: 120px;
            border-radius: 1.5rem;
            overflow: hidden;
            border: 4px solid var(--color-white);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            background-color: var(--color-white);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .logo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .profile-impact-orb {
            width: 168px;
            height: 168px;
            position: relative;
            display: grid;
            place-items: center;
            border-radius: 50%;
            color: #fff;
            background:
                radial-gradient(circle at 32% 27%, rgba(255,255,255,0.48), transparent 7%),
                radial-gradient(circle at 35% 30%, #C98A66 0%, #A85C40 30%, #4E3629 68%, #2C1E17 100%);
            border: 1px solid rgba(255,255,255,0.38);
            box-shadow: inset -18px -20px 28px rgba(0,0,0,0.27), inset 10px 10px 20px rgba(255,255,255,0.12), 0 22px 35px rgba(44,30,23,0.30);
            animation: impactOrbFloat 5s ease-in-out infinite;
        }
        .profile-impact-orb::before,
        .profile-impact-orb::after {
            content: '';
            position: absolute;
            border: 1px solid rgba(255,255,255,0.36);
            border-radius: 50%;
        }
        .profile-impact-orb::before {
            inset: -15px 18px;
            transform: rotate(58deg);
        }
        .profile-impact-orb::after {
            inset: 18px -15px;
            transform: rotate(-34deg);
        }
        .profile-impact-orb .orb-icon {
            z-index: 1;
            font-size: 3.4rem;
            filter: drop-shadow(0 4px 3px rgba(44,30,23,0.36));
        }
        .profile-impact-orb .orb-pulse {
            position: absolute;
            z-index: 2;
            right: 22px;
            bottom: 28px;
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            border: 3px solid rgba(255,255,255,0.9);
            border-radius: 50%;
            background: #159A61;
            box-shadow: 0 5px 12px rgba(0,0,0,0.22);
            font-size: 1rem;
        }
        @keyframes impactOrbFloat {
            0%, 100% { transform: translateY(0) rotate(-3deg); }
            50% { transform: translateY(-10px) rotate(3deg); }
        }
        @media (prefers-reduced-motion: reduce) {
            .profile-impact-orb { animation: none; }
        }
        .glass-side-card {
            background: var(--color-white);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 1.5rem;
            box-shadow: 0 10px 25px -5px rgba(78, 54, 41, 0.04);
        }
        .profile-content-area { position: relative; }
        .profile-side-symbol {
            position: absolute;
            top: 7rem;
            left: -8.5rem;
            display: grid;
            place-items: center;
            width: 116px;
            height: 116px;
            border: 1px solid rgba(78, 54, 41, 0.16);
            border-radius: 38px 54px 38px 54px;
            color: #B96745;
            background: linear-gradient(145deg, rgba(255,255,255,0.88), rgba(238,218,200,0.72));
            box-shadow: inset 7px 7px 13px rgba(255,255,255,0.85), inset -8px -8px 13px rgba(78,54,41,0.08), 0 17px 25px rgba(78,54,41,0.13);
            transform: rotate(-12deg);
            animation: sideSymbolFloat 6s ease-in-out infinite;
        }
        .profile-side-symbol i { font-size: 3.25rem; text-shadow: 0 3px 0 #F9EBDD, 0 7px 12px rgba(78,54,41,0.25); }
        .campaign-section-card { position: relative; overflow: hidden; }
        .campaign-space-symbol {
            position: absolute;
            right: 9%;
            bottom: 12%;
            display: grid;
            place-items: center;
            width: 92px;
            height: 92px;
            border: 1px solid rgba(255,255,255,0.28);
            border-radius: 50%;
            color: #FFF7EE;
            background: radial-gradient(circle at 31% 27%, rgba(255,255,255,0.45), transparent 10%), linear-gradient(140deg, #D28D64, #8D4C35 52%, #4E3629);
            box-shadow: inset -10px -11px 16px rgba(31,17,12,0.3), inset 6px 6px 12px rgba(255,255,255,0.12), 0 15px 25px rgba(0,0,0,0.25);
            animation: campaignSymbolFloat 5s ease-in-out infinite;
            pointer-events: none;
        }
        .campaign-space-symbol::before { content: ''; position: absolute; inset: -10px; border: 1px solid rgba(210,141,100,0.42); border-radius: 50%; animation: symbolPulse 2.8s ease-in-out infinite; }
        .campaign-space-symbol i { font-size: 2.5rem; filter: drop-shadow(0 4px 3px rgba(44,30,23,0.32)); }
        @keyframes sideSymbolFloat { 0%, 100% { transform: rotate(-12deg) translateY(0); } 50% { transform: rotate(-7deg) translateY(-8px); } }
        @keyframes campaignSymbolFloat { 0%, 100% { transform: translateY(0) rotate(-5deg); } 50% { transform: translateY(-8px) rotate(5deg); } }
        @keyframes symbolPulse { 0%, 100% { transform: scale(0.9); opacity: 0.5; } 50% { transform: scale(1.14); opacity: 0; } }
        @media (max-width: 1399.98px) { .profile-side-symbol { display: none; } }
        @media (max-width: 991.98px) { .campaign-space-symbol { display: none; } }
        .campaign-progress-bar {
            height: 8px;
            border-radius: 4px;
        }
        .review-card {
            border-left: 4px solid var(--color-green);
            background-color: #FAF6EE;
            color: #2F1F17;
        }
        /* Review cards use a light background even on this page's dark card theme. */
        body.box-dark-theme .review-card .text-brand-navy,
        body.box-dark-theme .review-card .text-brand-gray {
            color: #2F1F17 !important;
        }
        body.box-dark-theme .review-card .text-muted {
            color: #70635C !important;
        }
CSS;

include 'includes/header.php';
?>

<!-- Profile Banner -->
<section class="profile-banner position-relative">
    <div class="profile-bg-overlay"></div>
    <div class="container position-relative z-1 py-3 text-center text-md-start">
        <div class="row align-items-center g-4">
            <div class="col-md-auto d-flex justify-content-center">
                <div class="logo-box">
                    <img src="<?php echo htmlspecialchars($ngo['logo'] ?? 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=150&q=80'); ?>" alt="<?php echo htmlspecialchars($ngo['org_name']); ?> Logo">
                </div>
            </div>
            <div class="col-md">
                <div class="d-flex flex-wrap gap-2 justify-content-center justify-content-md-start align-items-center mb-2">
                    <h1 class="fw-bold mb-0 text-white" style="font-family: var(--font-heading);"><?php echo htmlspecialchars($ngo['org_name']); ?></h1>
                    <span class="badge bg-success border border-success-subtle rounded-pill py-1.5 px-3 small">
                        <i class="bi bi-patch-check-fill me-1"></i> Verified
                    </span>
                </div>
                <p class="lead opacity-75 mb-0"><i class="bi bi-geo-alt-fill text-brand-orange me-2"></i><?php echo htmlspecialchars($ngo['city']); ?>, India</p>
            </div>
            <div class="col-lg-auto d-none d-lg-flex justify-content-lg-end ms-lg-auto pe-lg-4" aria-hidden="true">
                <div class="profile-impact-orb">
                    <i class="bi bi-globe2 orb-icon"></i>
                    <span class="orb-pulse"><i class="bi bi-heart-fill"></i></span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Content Layout -->
<main class="container py-5 profile-content-area">
    <div class="profile-side-symbol" aria-hidden="true"><i class="bi bi-heart-pulse-fill"></i></div>
    <div class="row g-4">
        
        <!-- Left Sidebar: About & Core Info -->
        <div class="col-lg-4">
            <div class="glass-side-card p-4 mb-4">
                <h4 class="fw-bold text-brand-navy mb-3" style="font-family: var(--font-heading);">About Organisation</h4>
                <p class="text-brand-gray small mb-4" style="line-height: 1.7;"><?php echo htmlspecialchars($ngo['description']); ?></p>
                
                <h5 class="fw-bold text-brand-navy mb-2 small text-uppercase tracking-wider">Focus metrics</h5>
                <div class="row g-2 mb-4">
                    <div class="col-6">
                        <div class="p-3 bg-light rounded-3 text-center">
                            <div class="text-brand-green fw-bold fs-4"><?php echo (int) $trustMetrics['score']; ?>/100</div>
                            <span class="text-muted small">Trust & Impact</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-light rounded-3 text-center">
                            <div class="text-brand-orange fw-bold fs-4"><?php echo (int) $trustMetrics['activeVolunteers']; ?></div>
                            <span class="text-muted small">Active volunteers</span>
                        </div>
                    </div>
                </div>

                <h5 class="fw-bold text-brand-navy mb-3 small text-uppercase tracking-wider">Contact Details</h5>
                <ul class="list-unstyled text-brand-gray small mb-0 d-flex flex-column gap-3">
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-envelope text-brand-navy mt-0.5"></i>
                        <span><?php echo htmlspecialchars($ngo['email']); ?></span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-telephone text-brand-green mt-0.5"></i>
                        <span><?php echo htmlspecialchars($ngo['contact_phone']); ?></span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-geo-alt text-brand-orange mt-0.5"></i>
                        <span><?php echo htmlspecialchars($ngo['address']); ?></span>
                    </li>
                </ul>
            </div>
            
            <!-- Quick Action Links -->
            <div class="d-grid gap-2">
                <a href="login.php?role=donor" class="btn btn-brand-orange text-white py-3 rounded-pill fw-bold shadow-sm">
                    <i class="bi bi-heart-fill me-2"></i>Donate to NGO
                </a>
                <a href="login.php?role=volunteer" class="btn btn-brand-success py-3 rounded-pill fw-bold text-white shadow-sm">
                    <i class="bi bi-person-plus-fill me-2"></i>Volunteer With Us
                </a>
            </div>
        </div>

        <!-- Right Panels: Events, Campaigns, Testimonials -->
        <div class="col-lg-8">
            
            <!-- Active Campaigns Section -->
            <div class="card campaign-section-card border-0 shadow-sm rounded-4 p-4 mb-4" style="background-color: var(--color-white);">
                <h3 class="fw-bold text-brand-navy mb-4" style="font-family: var(--font-heading);"><i class="bi bi-heart-pulse-fill text-brand-orange me-2"></i>Active Campaigns</h3>
                <?php if (count($ngo_campaigns) > 0): ?>
                    <div class="campaign-space-symbol" aria-hidden="true"><i class="bi bi-stars"></i></div>
                <?php endif; ?>
                
                <?php if (count($ngo_campaigns) > 0): ?>
                    <div class="row g-3">
                        <?php foreach ($ngo_campaigns as $camp): ?>
                            <?php 
                            $percent = ($camp['goal_amount'] > 0) ? ($camp['raised_amount'] / $camp['goal_amount']) * 100 : 0;
                            ?>
                            <div class="col-md-6">
                                <div class="card h-100 border border-light rounded-4 overflow-hidden shadow-sm">
                                    <div style="height: 140px; overflow:hidden;">
                                        <img src="<?php echo htmlspecialchars($camp['image'] ?? 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=600&q=80'); ?>" class="w-100 h-100 object-fit-cover" alt="Campaign Banner">
                                    </div>
                                    <div class="p-3">
                                        <h5 class="fw-bold text-brand-navy small mb-2"><?php echo htmlspecialchars($camp['title']); ?></h5>
                                        <div class="d-flex justify-content-between text-muted small mb-1">
                                            <span>Raised: <strong>₹<?php echo number_format($camp['raised_amount']); ?></strong></span>
                                            <span>Goal: ₹<?php echo number_format($camp['goal_amount']); ?></span>
                                        </div>
                                        <div class="progress mb-3" style="height: 6px;">
                                            <div class="progress-bar bg-brand-orange" role="progressbar" style="width: <?php echo $percent; ?>%;"></div>
                                        </div>
                                        <a href="login.php?role=donor" class="btn btn-sm btn-brand-orange text-white w-100 rounded-pill py-1.5 fw-semibold">Donate Now</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted small">No active crowdfunding campaigns at the moment.</div>
                <?php endif; ?>
            </div>

            <!-- Upcoming Events Section -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" style="background-color: var(--color-white);">
                <h3 class="fw-bold text-brand-navy mb-4" style="font-family: var(--font-heading);"><i class="bi bi-calendar2-event-fill text-brand-green me-2"></i>Upcoming Events</h3>
                
                <?php if (count($ngo_events) > 0): ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($ngo_events as $event): ?>
                            <div class="p-3 border border-light rounded-4 d-flex flex-wrap align-items-center justify-content-between gap-3 shadow-sm">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="icon-circle bg-light-green text-brand-green rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                        <i class="bi bi-calendar3"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold text-brand-navy mb-1"><?php echo htmlspecialchars($event['title']); ?></h6>
                                        <span class="text-muted small d-block"><i class="bi bi-clock me-1"></i><?php echo date("F d, Y @ h:i A", strtotime($event['event_date'])); ?></span>
                                        <span class="text-muted small d-block"><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($event['location']); ?></span>
                                    </div>
                                </div>
                                <div>
                                    <a href="login.php?role=volunteer" class="btn btn-sm btn-brand-success text-white rounded-pill px-3 py-2 fw-semibold">Join As Volunteer</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted small">No approved upcoming events scheduled.</div>
                <?php endif; ?>
            </div>

            <!-- Community Reviews Section -->
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background-color: var(--color-white);" id="reviews">
                <h3 class="fw-bold text-brand-navy mb-4" style="font-family: var(--font-heading);"><i class="bi bi-chat-left-heart-fill text-brand-navy me-2"></i>Community Reviews</h3>
                <div class="alert alert-light border small">Trust &amp; Impact Score is calculated from verified platform activity and community feedback. Completed events: <strong><?php echo (int) $trustMetrics['completedEvents']; ?></strong> · Approved donations: <strong><?php echo (int) $trustMetrics['approvedDonations']; ?></strong> · Community reviews: <strong><?php echo (int) $trustMetrics['reviewCount']; ?></strong></div>
                <?php if (is_user_logged_in()): ?><form method="post" class="border rounded-4 p-3 mb-4"><input type="hidden" name="action" value="submit_review"><?php csrf_field(); ?><div class="row g-2"><div class="col-md-3"><select name="rating" class="form-select" required><option value="">Rating</option><?php for ($i=5; $i>=1; $i--): ?><option value="<?php echo $i; ?>"><?php echo $i; ?> stars</option><?php endfor; ?></select></div><div class="col-md-7"><input name="review_text" class="form-control" minlength="10" maxlength="1000" required placeholder="Share feedback after your completed interaction"></div><div class="col-md-2"><button class="btn btn-brand-success text-white w-100">Post</button></div></div></form><?php endif; ?>
                
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($reviews as $rev): ?>
                        <div class="p-3 rounded-3 review-card shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <strong class="text-brand-navy text-sm"><?php echo htmlspecialchars($rev['author']); ?></strong>
                                    <span class="badge bg-secondary text-white rounded-pill ms-2 px-2 py-0.5" style="font-size: 0.75rem;"><?php echo htmlspecialchars(ucfirst($rev['role'])); ?></span>
                                </div>
                                <span class="text-muted small"><?php echo date('M d, Y', strtotime($rev['created_at'])); ?></span>
                            </div>
                            <div class="text-warning mb-2">
                                <?php for ($i=1; $i<=$rev['rating']; $i++): ?>
                                    <i class="bi bi-star-fill"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="text-brand-gray small mb-0" style="line-height: 1.6; font-style: italic;">
                                "<?php echo htmlspecialchars($rev['review_text']); ?>"
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
        
    </div>
</main>

<?php include 'includes/footer.php'; ?>
