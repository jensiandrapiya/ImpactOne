<?php
/**
 * ImpactOne — Events Listing (events.php)
 * Browse and search active community events.
 */
require_once __DIR__ . '/config/app.php';

$pageTitle = 'ImpactOne | Discover Events';

// Get filter inputs
$search = trim($_GET['search'] ?? '');
$city = trim($_GET['city'] ?? '');
$category = trim($_GET['category'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$skill = trim($_GET['skill'] ?? '');

// Fetch distinct cities and categories for filters
$cities = [];
$categories = [];
try {
    $cities = $pdo->query("SELECT DISTINCT city FROM ngos WHERE city IS NOT NULL AND city != '' ORDER BY city ASC")->fetchAll(PDO::FETCH_COLUMN);
    $categories = $pdo->query("SELECT DISTINCT category FROM events WHERE status = 'approved' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    error_log("Failed to load filter choices: " . $e->getMessage());
}

// Build query
$query = "SELECT e.*, n.org_name, n.city AS ngo_city, n.logo AS ngo_logo 
          FROM events e
          JOIN ngos n ON e.ngo_id = n.id
          WHERE e.status = 'approved'";
$params = [];

if ($search !== '') {
    $query .= " AND (e.title LIKE ? OR e.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($city !== '') {
    $query .= " AND n.city = ?";
    $params[] = $city;
}

if ($category !== '') {
    $query .= " AND e.category = ?";
    $params[] = $category;
}

if ($date_from !== '') {
    $query .= " AND e.event_date >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if ($date_to !== '') {
    $query .= " AND e.event_date <= ?";
    $params[] = $date_to . ' 23:59:59';
}

if ($skill !== '') {
    $query .= " AND (e.description LIKE ? OR e.title LIKE ?)";
    $params[] = "%$skill%";
    $params[] = "%$skill%";
}

$query .= " ORDER BY e.created_at ASC, e.id ASC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $eventsList = $stmt->fetchAll();
} catch (Exception $e) {
    $eventsList = [];
    set_flash_message('error', 'Error loading events: ' . $e->getMessage());
}

// Show three event cards per page and preserve all selected filters.
$perPage = 3;
$totalEvents = count($eventsList);
$totalPages = max(1, (int) ceil($totalEvents / $perPage));
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$currentPage = min($currentPage, $totalPages);
$eventsList = array_slice($eventsList, ($currentPage - 1) * $perPage, $perPage);

function eventPageUrl(int $page): string {
    $query = $_GET;
    $query['page'] = $page;
    return 'events.php?' . http_build_query($query);
}

$pageStyles = <<<'CSS'
    .events-hero-art { position: absolute; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; }
    .events-hero-art > * { position: absolute; display: grid; place-items: center; }
    .event-calendar { right: clamp(2rem, 10vw, 11rem); bottom: 1.25rem; width: 5.8rem; height: 6.15rem; border: 2px solid rgba(255,249,241,.36); border-radius: 1.2rem; color: #fff9f1; background: linear-gradient(145deg, #d18a65, #79412d); box-shadow: inset 8px 8px 13px rgba(255,255,255,.22), inset -9px -9px 15px rgba(66,29,18,.3), 14px 16px 0 rgba(78,38,24,.52), 0 17px 25px rgba(0,0,0,.22); transform: rotate(8deg); animation: eventCalendarFloat 5.4s ease-in-out infinite; }
    .event-calendar i { font-size: 3.3rem; filter: drop-shadow(0 5px 3px rgba(0,0,0,.24)); }
    .event-heart { right: clamp(7.6rem, 16vw, 18rem); bottom: 5rem; width: 2.8rem; height: 2.8rem; border: 1px solid rgba(255,249,241,.34); border-radius: 50%; color: #fff9f1; background: linear-gradient(145deg, #ed8d72, #b44835); box-shadow: inset 5px 5px 8px rgba(255,255,255,.22), inset -6px -6px 9px rgba(92,25,18,.28), 0 9px 14px rgba(0,0,0,.22); animation: eventHeartPulse 2.4s ease-in-out .35s infinite; }
    .event-heart i { font-size: 1.35rem; filter: drop-shadow(0 4px 3px rgba(0,0,0,.22)); }
    .event-hands { left: clamp(2rem, 10vw, 11rem); bottom: 2rem; width: 4.3rem; height: 4.3rem; border-radius: 36% 64% 52% 48%; color: #fff9f1; background: linear-gradient(145deg, #5f9271, #274735); box-shadow: inset 6px 6px 10px rgba(255,255,255,.17), inset -7px -7px 12px rgba(8,29,19,.28), 0 12px 18px rgba(0,0,0,.2); transform: rotate(-13deg); animation: eventHandsFloat 4.8s ease-in-out 1s infinite; }
    .event-hands i { font-size: 2.35rem; filter: drop-shadow(0 5px 3px rgba(0,0,0,.24)); }
    .event-sparkle { left: clamp(6rem, 17vw, 19rem); top: 2.6rem; color: #f8d990; font-size: 1.85rem; filter: drop-shadow(0 5px 5px rgba(0,0,0,.22)); animation: eventSparkle 3.2s ease-in-out infinite; }
    .events-hero-art ~ h1, .events-hero-art ~ p { position: relative; z-index: 1; }
    @keyframes eventCalendarFloat { 50% { transform: translateY(-13px) rotate(-2deg); } }
    @keyframes eventHeartPulse { 50% { transform: translateY(-8px) scale(1.18); } }
    @keyframes eventHandsFloat { 50% { transform: translate(7px, -10px) rotate(-5deg); } }
    @keyframes eventSparkle { 50% { transform: scale(1.25) rotate(20deg); opacity: .7; } }
    @media (max-width: 767.98px) { .events-hero-art { opacity: .34; } .event-calendar { right: -.8rem; } .event-hands { left: -.7rem; } .event-sparkle { display: none; } }
    @media (prefers-reduced-motion: reduce) { .events-hero-art * { animation: none !important; } }
CSS;

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5 mt-5">
    <!-- Hero Header -->
    <div class="text-center mb-5 mt-3 page-intro page-intro-dark">
        <div class="events-hero-art" aria-hidden="true">
            <span class="event-calendar"><i class="bi bi-calendar-heart-fill"></i></span>
            <span class="event-heart"><i class="bi bi-heart-fill"></i></span>
            <span class="event-hands"><i class="bi bi-hand-index-thumb-fill"></i></span>
            <span class="event-sparkle"><i class="bi bi-stars"></i></span>
        </div>
        <h1 class="fw-bold text-brand-navy mb-2" style="color: #4E3629;">Discover Volunteering Events</h1>
        <p class="text-muted col-md-8 mx-auto">Be the change you want to see. Find and apply to community service events near you matching your skills and interest.</p>
    </div>

    <!-- Filters Bar Card -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-5 motion-card" style="background: var(--color-white);">
        <form method="GET" action="events.php" class="row g-3">
            <!-- Search Text -->
            <div class="col-md-4">
                <label for="search" class="form-label small fw-semibold text-muted">Search Keyword</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control bg-light border-0" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="e.g. Plantation, Food...">
                </div>
            </div>

            <!-- City Filter -->
            <div class="col-md-2">
                <label for="city" class="form-label small fw-semibold text-muted">City</label>
                <select class="form-select bg-light border-0" id="city" name="city">
                    <option value="">All Cities</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?php echo htmlspecialchars($c); ?>" <?php echo $city === $c ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Category Filter -->
            <div class="col-md-2">
                <label for="category" class="form-label small fw-semibold text-muted">Category</label>
                <select class="form-select bg-light border-0" id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Skill Matching Filter -->
            <div class="col-md-2">
                <label for="skill" class="form-label small fw-semibold text-muted">Required Skill</label>
                <input type="text" class="form-control bg-light border-0" id="skill" name="skill" value="<?php echo htmlspecialchars($skill); ?>" placeholder="e.g. Teaching, Logistics">
            </div>

            <!-- Date Range From -->
            <div class="col-md-2 d-grid align-items-end">
                <button type="submit" class="btn btn-brand-success py-2 w-100 rounded-pill text-white fw-semibold" style="background-color: #B97A57; border: none;">
                    Filter <i class="bi bi-funnel ms-1"></i>
                </button>
            </div>
            
            <!-- Date Filters Collapsible Toggle -->
            <div class="col-12 mt-2">
                <a class="text-brand-green small fw-semibold text-decoration-none d-inline-flex align-items-center gap-1" data-bs-toggle="collapse" href="#advancedDates" role="button" aria-expanded="false" aria-controls="advancedDates" style="color: #B97A57;">
                    <i class="bi bi-plus-circle"></i> Advanced Date Range
                </a>
                <div class="collapse <?php echo ($date_from || $date_to) ? 'show' : ''; ?> mt-3" id="advancedDates">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="date_from" class="form-label small text-muted">Events starting from</label>
                            <input type="date" class="form-control bg-light border-0" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="date_to" class="form-label small text-muted">Events ending before</label>
                            <input type="date" class="form-control bg-light border-0" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Events Grid -->
    <div class="row g-4">
        <?php if (count($eventsList) === 0): ?>
            <div class="col-12 text-center py-5">
                <img src="https://images.unsplash.com/photo-1594322436404-5a0526db4d13?auto=format&fit=crop&w=300&q=80" alt="No events" class="rounded-4 opacity-50 mb-3" style="max-height: 150px;">
                <h4 class="text-muted fw-semibold">No Active Events Found</h4>
                <p class="text-muted small">Try removing or adjusting your search filters above.</p>
                <a href="events.php" class="btn btn-sm btn-outline-navy mt-2" style="border: 1px solid #4E3629; color: #4E3629;">Clear Filters</a>
            </div>
        <?php else: ?>
            <?php foreach ($eventsList as $evt): ?>
                <?php 
                $volsNeeded = (int)$evt['vols_needed'];
                $volsJoined = (int)$evt['vols_joined'];
                $percentJoined = $volsNeeded > 0 ? round(($volsJoined / $volsNeeded) * 100) : 100;
                $percentJoined = min(100, $percentJoined);
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden motion-card" style="background: var(--color-white);">
                        <!-- Event Image -->
                        <div class="position-relative">
                            <img src="<?php echo htmlspecialchars(upload_url($evt['image'] ?? 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=600&q=80'), ENT_QUOTES, 'UTF-8'); ?>" 
                                 class="card-img-top motion-image" alt="Event cover" style="height: 200px; object-fit: cover;">
                            <span class="position-absolute top-0 end-0 bg-brand-green text-white px-3 py-1 rounded-start-pill mt-3 fs-7 fw-semibold" style="background-color: #B97A57; font-size: 0.8rem;">
                                <?php echo htmlspecialchars($evt['category']); ?>
                            </span>
                        </div>
                        
                        <!-- Event Body -->
                        <div class="card-body p-4 d-flex flex-column">
                            <!-- NGO Info -->
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center text-white font-bold text-uppercase small" style="width: 30px; height: 30px; border: 1px solid #4E3629; background-color: #4E3629; font-size: 0.75rem;">
                                    <?php echo strtoupper(substr($evt['org_name'], 0, 2)); ?>
                                </div>
                                <span class="small text-muted fw-medium"><?php echo htmlspecialchars($evt['org_name']); ?></span>
                                <span class="ms-auto badge text-white fw-semibold border rounded-pill fs-8" style="background-color: #4E3629; border-color: #4E3629 !important; font-size: 0.75rem;">
                                    <i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($evt['ngo_city']); ?>
                                </span>
                            </div>
                            
                            <!-- Title -->
                            <h5 class="card-title fw-bold text-brand-navy mb-2" style="color: #4E3629; font-size: 1.1rem; line-height: 1.4;">
                                <?php echo htmlspecialchars($evt['title']); ?>
                            </h5>
                            
                            <!-- Date & Time -->
                            <p class="card-text small text-muted mb-3">
                                <i class="bi bi-calendar-event me-2 text-brand-green" style="color: #B97A57;"></i>
                                <?php echo date('F d, Y @ h:i A', strtotime($evt['event_date'])); ?>
                            </p>
                            
                            <!-- Description -->
                            <p class="card-text small text-muted text-truncate-3 mb-4 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                <?php echo htmlspecialchars($evt['description']); ?>
                            </p>
                            
                            <!-- Progress Bar -->
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span>Joined: <strong><?php echo $volsJoined; ?></strong> / <?php echo $volsNeeded; ?></span>
                                    <span><?php echo $percentJoined; ?>% Filled</span>
                                </div>
                                <div class="progress animate-progress rounded-pill mb-4" style="height: 6px; background-color: #e9ecef;">
                                    <div class="progress-bar rounded-pill" role="progressbar" style="width: <?php echo $percentJoined; ?>%; background-color: #B97A57;" aria-valuenow="<?php echo $percentJoined; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    <i class="bi bi-people-fill progress-marker" style="--marker-color: #B97A57;" aria-hidden="true"></i>
                                </div>
                                
                                <!-- Link to Detail -->
                                <a href="event-details.php?id=<?php echo $evt['id']; ?>" class="btn w-100 py-2 btn-brand-navy rounded-pill fw-semibold text-white text-center" style="background-color: #4E3629; border: none; font-size: 0.9rem;">
                                    View Details <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($totalEvents > $perPage): ?>
        <nav class="impact-pagination d-flex justify-content-center mt-5" aria-label="Events pages">
            <ul class="pagination pagination-lg mb-0">
                <li class="page-item <?php echo $currentPage === 1 ? 'disabled' : ''; ?>"><a class="page-link" href="<?php echo htmlspecialchars(eventPageUrl(max(1, $currentPage - 1))); ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
                <?php for ($page = 1; $page <= $totalPages; $page++): ?>
                    <li class="page-item <?php echo $page === $currentPage ? 'active' : ''; ?>"><a class="page-link" href="<?php echo htmlspecialchars(eventPageUrl($page)); ?>"><?php echo $page; ?></a></li>
                <?php endfor; ?>
                <li class="page-item <?php echo $currentPage === $totalPages ? 'disabled' : ''; ?>"><a class="page-link" href="<?php echo htmlspecialchars(eventPageUrl(min($totalPages, $currentPage + 1))); ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
