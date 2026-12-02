<?php
/**
 * ImpactOne — Volunteer Dashboard (volunteer/dashboard.php)
 * Volunteer overview of service hours, upcoming joined events, and matches.
 */
require_once __DIR__ . '/../config/app.php';
require_volunteer();

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];

// Fetch volunteer stats
$hours = 0;
$joinedCount = 0;
$certsCount = 0;
$completedEventsCount = 0;
$impactScore = 0;
$impactLevel = 'Beginner';
$achievementsCount = 0;
$levelData = getImpactLevel(0);
$monthlyHours = $categories = $recentActivities = [];

try {
    // Trigger achievements and score updates dynamically
    check_and_unlock_achievements($pdo, $userId);
    update_volunteer_impact_data($pdo, $userId);

    // 1. Service hours are based on the hours credited at attendance check-in.
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(a.hours_credited), 0) FROM attendance a JOIN event_applications ea ON ea.id = a.application_id WHERE ea.volunteer_id = ? AND ea.status = 'attended'");
    $stmt->execute([$userId]);
    $hours = (float)$stmt->fetchColumn();

    // 2. Joined Events Count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM event_applications WHERE volunteer_id = ? AND status IN ('approved', 'attended')");
    $stmt->execute([$userId]);
    $joinedCount = (int)$stmt->fetchColumn();

    // 3. Certificates Earned
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE volunteer_id = ?");
    $stmt->execute([$userId]);
    $certsCount = (int)$stmt->fetchColumn();

    // 4. Completed Events Count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM event_applications WHERE volunteer_id = ? AND status = 'attended'");
    $stmt->execute([$userId]);
    $completedEventsCount = (int)$stmt->fetchColumn();

    // 5. Fetch updated impact info
    $stmt = $pdo->prepare("SELECT impact_score, impact_level, badges FROM volunteers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $vol = $stmt->fetch();
    if ($vol) {
        $impactScore = (int)$vol['impact_score'];
        $impactLevel = $vol['impact_level'];
        if (!empty($vol['badges'])) {
            $badges = json_decode($vol['badges'], true);
            if (is_array($badges)) {
                $achievementsCount = count($badges);
            }
        }
    }
    $levelData = getImpactLevel($impactScore);
    $stmt = $pdo->prepare("SELECT DATE_FORMAT(e.event_date, '%b %Y') AS label, COALESCE(SUM(a.hours_credited), 0) AS hours FROM attendance a JOIN event_applications ea ON ea.id = a.application_id JOIN events e ON e.id = ea.event_id WHERE ea.volunteer_id = ? AND ea.status = 'attended' AND a.verified_by_ngo = 1 GROUP BY DATE_FORMAT(e.event_date, '%Y-%m'), DATE_FORMAT(e.event_date, '%b %Y') ORDER BY MIN(e.event_date)");
    $stmt->execute([$userId]); $monthlyHours = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT e.category, COUNT(*) AS events FROM event_applications ea JOIN events e ON e.id = ea.event_id WHERE ea.volunteer_id = ? AND ea.status = 'attended' GROUP BY e.category ORDER BY events DESC");
    $stmt->execute([$userId]); $categories = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT e.title, e.category, e.event_date, a.hours_credited FROM attendance a JOIN event_applications ea ON ea.id = a.application_id JOIN events e ON e.id = ea.event_id WHERE ea.volunteer_id = ? AND ea.status = 'attended' AND a.verified_by_ngo = 1 ORDER BY e.event_date DESC LIMIT 8");
    $stmt->execute([$userId]); $recentActivities = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to load volunteer stats: " . $e->getMessage());
}

// Fetch upcoming joined events
$upcomingEvents = [];
try {
    $stmt = $pdo->prepare("SELECT e.*, n.org_name 
                          FROM event_applications ea 
                          JOIN events e ON ea.event_id = e.id 
                          JOIN ngos n ON e.ngo_id = n.id 
                          WHERE ea.volunteer_id = ? AND ea.status = 'approved' AND e.event_date >= NOW() 
                          ORDER BY e.event_date ASC 
                          LIMIT 3");
    $stmt->execute([$userId]);
    $upcomingEvents = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to load upcoming events: " . $e->getMessage());
}

// Fetch recommended events
$recommendedEvents = [];
try {
    // Get volunteer details
    $stmt = $pdo->prepare("SELECT * FROM volunteers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $volProfile = $stmt->fetch();
    
    $cityFilter = '';
    if ($volProfile && !empty($volProfile['city'])) {
        $cityFilter = $volProfile['city'];
    }
    
    // Find events matching category or city
    $stmt = $pdo->prepare("SELECT e.*, n.org_name 
                          FROM events e
                          JOIN ngos n ON e.ngo_id = n.id
                          WHERE e.status = 'approved' AND e.event_date >= NOW() 
                          AND e.id NOT IN (SELECT event_id FROM event_applications WHERE volunteer_id = ?)
                          ORDER BY (CASE WHEN n.city = ? THEN 1 ELSE 0 END) DESC, e.event_date ASC
                          LIMIT 3");
    $stmt->execute([$userId, $cityFilter]);
    $recommendedEvents = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to load recommended events: " . $e->getMessage());
}

$pageTitle = 'ImpactOne | Volunteer Dashboard';
include __DIR__ . '/../includes/dashboard-header.php';
?>

<?php
// Display newly unlocked achievements
if (isset($_SESSION['unlocked_badges_alerts']) && !empty($_SESSION['unlocked_badges_alerts'])):
    foreach ($_SESSION['unlocked_badges_alerts'] as $alert):
?>
    <div class="alert alert-success alert-dismissible fade show rounded-4 mb-4 shadow-sm border-0 border-start border-success border-4 shadow" role="alert">
        <div class="d-flex align-items-center gap-3">
            <div class="fs-2">🎉</div>
            <div>
                <h6 class="alert-heading fw-bold mb-1 text-success">Achievement Unlocked!</h6>
                <p class="mb-0 small fw-medium text-muted">You earned the badge <strong><?php echo htmlspecialchars($alert['title']); ?></strong>: <?php echo htmlspecialchars($alert['desc']); ?> (+50 Impact Points)</p>
            </div>
        </div>
        <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php 
    endforeach;
    // Clear alerts after displaying them once
    unset($_SESSION['unlocked_badges_alerts']);
endif;
?>

<?php if ($monthlyHours || $categories || $recentActivities): ?>
<div class="row g-4 mb-4">
    <div class="col-lg-7"><div class="card-custom p-4 h-100"><h5 class="fw-bold text-brand-navy">My Activity</h5><p class="small text-muted">Verified service hours by month</p><canvas id="hoursChart" height="130"></canvas></div></div>
    <div class="col-lg-5"><div class="card-custom p-4 h-100"><h5 class="fw-bold text-brand-navy">Contribution Categories</h5><?php $categoryTotal = array_sum(array_column($categories, 'events')); foreach ($categories as $category): $percent = $categoryTotal ? round($category['events'] * 100 / $categoryTotal) : 0; ?><div class="mb-3"><div class="d-flex justify-content-between small"><span><?php echo htmlspecialchars($category['category']); ?></span><span><?php echo $percent; ?>%</span></div><div class="progress" style="height:8px"><div class="progress-bar" style="width:<?php echo $percent; ?>%;background:#B97A57"></div></div></div><?php endforeach; if (!$categories): ?><p class="text-muted small mb-0">Completed event categories will appear here.</p><?php endif; ?></div></div>
    <div class="col-12"><div class="card-custom p-4"><h5 class="fw-bold text-brand-navy">Recent Verified Activity</h5><?php if ($recentActivities): ?><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Event</th><th>Category</th><th>Date</th><th>Hours</th></tr></thead><tbody><?php foreach ($recentActivities as $activity): ?><tr><td><?php echo htmlspecialchars($activity['title']); ?></td><td><?php echo htmlspecialchars($activity['category']); ?></td><td><?php echo date('M d, Y', strtotime($activity['event_date'])); ?></td><td><?php echo (int) $activity['hours_credited']; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="text-muted small mb-0">No verified activity yet.</p><?php endif; ?></div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script><script>new Chart(document.getElementById('hoursChart'),{type:'bar',data:{labels:<?php echo json_encode(array_column($monthlyHours, 'label')); ?>,datasets:[{label:'Service hours',data:<?php echo json_encode(array_map('intval', array_column($monthlyHours, 'hours'))); ?>,backgroundColor:'#B97A57',borderRadius:6}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});</script>
<?php endif; ?>

<!-- Quick Stats Section -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card-custom stat-card">
            <div>
                <span class="text-muted small fw-semibold d-block mb-1">Service Hours</span>
                <h3 class="fw-bold text-brand-navy mb-0"><?php echo $hours; ?> hrs</h3>
            </div>
            <div class="stat-icon" style="background-color: var(--color-green-soft); color: var(--color-green);">
                <i class="bi bi-clock-history"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-custom stat-card">
            <div>
                <span class="text-muted small fw-semibold d-block mb-1">Joined Events</span>
                <h3 class="fw-bold text-brand-navy mb-0"><?php echo $joinedCount; ?></h3>
            </div>
            <div class="stat-icon" style="background-color: var(--color-navy-soft); color: var(--color-navy);">
                <i class="bi bi-calendar2-heart"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-custom stat-card">
            <div>
                <span class="text-muted small fw-semibold d-block mb-1">Certificates Earned</span>
                <h3 class="fw-bold text-brand-navy mb-0"><?php echo $certsCount; ?></h3>
            </div>
            <div class="stat-icon" style="background-color: var(--color-orange-soft); color: var(--color-orange);">
                <i class="bi bi-award"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-custom stat-card"><div><span class="text-muted small fw-semibold d-block mb-1">Achievement Badges</span><h3 class="fw-bold text-brand-navy mb-0"><?php echo $achievementsCount; ?></h3></div><div class="stat-icon" style="background-color: var(--color-orange-soft); color: var(--color-orange);"><i class="bi bi-patch-check-fill"></i></div></div>
    </div>
</div>

<div class="card-custom p-4 mb-4"><h5 class="fw-bold text-brand-navy mb-3">My Achievement Badges</h5><div class="d-flex flex-wrap gap-2"><?php if (!empty($badges)): foreach ($badges as $badgeKey): $definition = get_achievement_definitions()[$badgeKey] ?? null; if ($definition): ?><span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2"><i class="bi <?php echo $definition['icon']; ?> me-1"></i><?php echo htmlspecialchars($definition['title']); ?></span><?php endif; endforeach; else: ?><span class="text-muted small">Complete verified events to earn your first badge.</span><?php endif; ?></div></div>

<?php if ($hours == 0 && $joinedCount == 0 && $certsCount == 0): ?>
    <div class="card-custom p-4 mb-4 border-start border-4 border-primary">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h5 class="fw-bold mb-1"><i class="bi bi-rocket-takeoff me-2"></i>Start your volunteer journey</h5>
                <p class="text-muted small mb-0">Apply to an event, wait for NGO approval, then the NGO confirms your attendance to award service hours and a certificate.</p>
            </div>
            <a href="available-events.php" class="btn btn-primary"><i class="bi bi-calendar-plus me-2"></i>Browse Events</a>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Upcoming joined events panel -->
    <div class="col-lg-7">
        <div class="card-custom p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold text-brand-navy mb-0"><i class="bi bi-calendar-event text-brand-green me-2" style="color: #B97A57;"></i>Upcoming Schedule</h5>
                <a href="joined-events.php" class="small text-brand-green text-decoration-none fw-semibold">View All</a>
            </div>
            
            <?php if (count($upcomingEvents) === 0): ?>
                <div class="text-center py-4">
                    <i class="bi bi-calendar-x fs-1 text-muted mb-2"></i>
                    <p class="text-muted mb-0 small">No upcoming events scheduled. Go find matching drives!</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($upcomingEvents as $evt): ?>
                        <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4 border-0">
                            <div class="bg-brand-navy text-white rounded-3 p-2 text-center" style="min-width: 60px; background-color: #4E3629;">
                                <span class="d-block fw-bold leading-none fs-5"><?php echo date('d', strtotime($evt['event_date'])); ?></span>
                                <span class="d-block small text-uppercase" style="font-size: 0.65rem; opacity: 0.8;"><?php echo date('M', strtotime($evt['event_date'])); ?></span>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <h6 class="fw-bold text-brand-navy text-truncate mb-1"><?php echo htmlspecialchars($evt['title']); ?></h6>
                                <span class="small text-muted d-block text-truncate"><i class="bi bi-building me-1"></i><?php echo htmlspecialchars($evt['org_name']); ?></span>
                                <span class="small text-muted d-block text-truncate"><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($evt['location']); ?></span>
                            </div>
                            <div>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1.5 fs-7"><i class="bi bi-patch-check-fill me-1"></i>Approved</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- AI/Smart Recommended events panel -->
    <div class="col-lg-5">
        <div class="card-custom p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold text-brand-navy mb-0"><i class="bi bi-stars text-brand-orange me-2" style="color: #BC5434;"></i>Recommended for You</h5>
                <a href="available-events.php" class="small text-brand-green text-decoration-none fw-semibold">More</a>
            </div>
            
            <?php if (count($recommendedEvents) === 0): ?>
                <div class="text-center py-4">
                    <i class="bi bi-emoji-smile fs-1 text-muted mb-2"></i>
                    <p class="text-muted mb-0 small">Check back later for curated event suggestions.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($recommendedEvents as $evt): ?>
                        <div class="border-bottom pb-3 mb-1">
                            <span class="badge bg-light text-brand-orange border rounded-pill px-2.5 py-1 small fw-semibold mb-2" style="color: #BC5434 !important;">
                                <?php echo htmlspecialchars($evt['category']); ?>
                            </span>
                            <h6 class="fw-bold text-brand-navy mb-1" style="font-size: 0.95rem;"><?php echo htmlspecialchars($evt['title']); ?></h6>
                            <span class="small text-muted d-block mb-3"><i class="bi bi-building me-1"></i><?php echo htmlspecialchars($evt['org_name']); ?></span>
                            <a href="../event-details.php?id=<?php echo $evt['id']; ?>" class="btn btn-sm btn-outline-navy w-100 rounded-pill" style="border: 1px solid #4E3629; color: #4E3629; font-size: 0.8rem;">
                                View Details & Apply
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
