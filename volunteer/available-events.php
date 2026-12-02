<?php
/**
 * ImpactOne — Matching Events (volunteer/available-events.php)
 * Lists events matching volunteer parameters with filter utilities.
 */
require_once __DIR__ . '/../config/app.php';
require_volunteer();

$userId = $_SESSION['user_id'];

// Load volunteer profile to assist matching
$volProfile = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM volunteers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $volProfile = $stmt->fetch();
} catch (Exception $e) {}

// Retrieve matching events
$events = [];
try {
    $interests = array_map('trim', explode(',', $volProfile['interests'] ?? ''));
    $skills = array_map('trim', explode(',', $volProfile['skills'] ?? ''));
    
    // Select events the volunteer hasn't applied for yet
    $query = "SELECT e.*, n.org_name, n.city AS ngo_city 
              FROM events e
              JOIN ngos n ON e.ngo_id = n.id
              WHERE e.status = 'approved'
              AND e.id NOT IN (SELECT event_id FROM event_applications WHERE volunteer_id = ?)";
    $params = [$userId];
    
    $query .= " ORDER BY e.event_date ASC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $events = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed matching available events: " . $e->getMessage());
}

$pageTitle = 'ImpactOne | Matching Events';
include __DIR__ . '/../includes/dashboard-header.php';
?>

<!-- Header banner -->
<div class="card-custom dashboard-hero-card p-4 mb-4">
    <h5 class="fw-bold mb-1 text-white"><i class="bi bi-calendar-event text-brand-orange me-2" style="color: #BC5434;"></i>All Available Events</h5>
    <p class="hero-subtitle small mb-0">Explore every approved event that is available for you to join.</p>
</div>

<!-- Available cards listing -->
<div class="row g-4">
    <?php if (count($events) === 0): ?>
        <div class="col-12 text-center py-5">
            <i class="bi bi-emoji-neutral fs-1 text-muted mb-2"></i>
            <h5 class="text-muted fw-semibold">No New Recommendations Found</h5>
            <p class="text-muted small">Update your interests in "My Profile" to unlock more recommendations, or check the public events page.</p>
            <a href="../events.php" class="btn btn-sm btn-outline-navy mt-2" style="border: 1px solid #4E3629; color: #4E3629;">Browse Public Events</a>
        </div>
    <?php else: ?>
        <?php foreach ($events as $evt): ?>
            <?php 
            $needed = (int)$evt['vols_needed'];
            $joined = (int)$evt['vols_joined'];
            $left = max(0, $needed - $joined);
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card-custom h-100 overflow-hidden d-flex flex-column" style="background: var(--color-white);">
                    <img src="<?php echo htmlspecialchars(!empty($evt['image']) ? upload_url($evt['image']) : 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=600&q=80', ENT_QUOTES, 'UTF-8'); ?>" 
                         class="card-img-top" alt="Cover" style="height: 160px; object-fit: cover;"
                         onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&amp;fit=crop&amp;w=600&amp;q=80';">
                    <div class="card-body p-4 d-flex flex-column">
                        <span class="badge bg-light text-brand-orange border rounded-pill px-2.5 py-1 small fw-semibold mb-2 align-self-start" style="color: #BC5434 !important; font-size: 0.75rem;">
                            <?php echo htmlspecialchars($evt['category']); ?>
                        </span>
                        
                        <h6 class="fw-bold text-brand-navy mb-2"><?php echo htmlspecialchars($evt['title']); ?></h6>
                        <span class="small text-muted d-block mb-1"><i class="bi bi-building me-1"></i><?php echo htmlspecialchars($evt['org_name']); ?></span>
                        <span class="small text-muted d-block mb-3"><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($evt['ngo_city']); ?></span>
                        
                        <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                            <span class="small text-muted">Seats Left: <strong><?php echo $left; ?></strong></span>
                            <a href="../event-details.php?id=<?php echo $evt['id']; ?>" class="btn btn-sm btn-brand-navy rounded-pill px-3 text-white" style="background-color: #4E3629; border: none; font-size: 0.8rem;">
                                Apply Now <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
