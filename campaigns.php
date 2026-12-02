<?php
/**
 * ImpactOne — Campaigns Listing (campaigns.php)
 * Browse active fundraising and material support campaigns.
 */
require_once __DIR__ . '/config/app.php';

$pageTitle = 'ImpactOne | Active Campaigns';

// Get filter inputs
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$sort = trim($_GET['sort'] ?? 'oldest');

// Fetch distinct categories for filters
$categories = [];
try {
    $categories = $pdo->query("SELECT DISTINCT category FROM campaigns WHERE status = 'active' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    error_log("Failed to load campaign categories: " . $e->getMessage());
}

// Build query
$query = "SELECT c.*, n.org_name, n.logo AS ngo_logo, n.city AS ngo_city 
          FROM campaigns c
          JOIN ngos n ON c.ngo_id = n.id
          WHERE c.status = 'active'";
$params = [];

if ($search !== '') {
    $query .= " AND (c.title LIKE ? OR c.description LIKE ? OR n.org_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category !== '') {
    $query .= " AND c.category = ?";
    $params[] = $category;
}

// Sorting logic
if ($sort === 'most_funded') {
    $query .= " ORDER BY (c.raised_amount / c.goal_amount) DESC";
} elseif ($sort === 'goal_desc') {
    $query .= " ORDER BY c.goal_amount DESC";
} elseif ($sort === 'newest') {
    $query .= " ORDER BY c.created_at DESC, c.id DESC";
} else {
    // Default: show the oldest campaigns first so recently created campaigns are on the last page.
    $query .= " ORDER BY c.created_at ASC, c.id ASC";
}

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $campaignsList = $stmt->fetchAll();
} catch (Exception $e) {
    $campaignsList = [];
    set_flash_message('error', 'Error loading campaigns: ' . $e->getMessage());
}

// Show three campaign cards per page and preserve search, category, and sorting.
$perPage = 3;
$totalCampaigns = count($campaignsList);
$totalPages = max(1, (int) ceil($totalCampaigns / $perPage));
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$currentPage = min($currentPage, $totalPages);
$campaignsList = array_slice($campaignsList, ($currentPage - 1) * $perPage, $perPage);

function campaignPageUrl(int $page): string {
    $query = $_GET;
    $query['page'] = $page;
    return 'campaigns.php?' . http_build_query($query);
}

$pageStyles = <<<'CSS'
    .campaign-hero-art { position: absolute; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; }
    .campaign-hero-art > * { position: absolute; display: grid; place-items: center; }
    .campaign-hero-art i { filter: drop-shadow(0 8px 6px rgba(0, 0, 0, .24)); }
    .campaign-hands { left: clamp(1.25rem, 8vw, 9rem); bottom: 1.5rem; width: 5.6rem; height: 5.6rem; border-radius: 35% 65% 55% 45%; color: #fff9f1; background: linear-gradient(145deg, #d38b65, #81452e); box-shadow: inset 7px 7px 12px rgba(255,255,255,.18), inset -8px -8px 15px rgba(63,27,18,.24), 0 15px 25px rgba(0,0,0,.2); transform: rotate(-10deg); animation: campaignHandsFloat 5.5s ease-in-out infinite; }
    .campaign-hands i { font-size: 3rem; }
    .campaign-heart { left: clamp(4.75rem, 12vw, 13rem); bottom: 5.25rem; color: #fff9f1; font-size: 2.15rem; animation: campaignHeartPulse 2.2s ease-in-out infinite; }
    .campaign-coin { right: clamp(1.5rem, 8vw, 9rem); border: 2px solid rgba(255,249,241,.42); border-radius: 50%; color: #fff5cf; background: linear-gradient(145deg, #f5cb69, #bf7c2b); box-shadow: inset 5px 5px 8px rgba(255,255,255,.3), inset -6px -6px 9px rgba(101,55,12,.26), 0 10px 16px rgba(0,0,0,.22); animation: campaignCoinFloat 4s ease-in-out infinite; }
    .campaign-coin i { font-size: 1.25rem; }
    .campaign-coin-one { top: 2.8rem; width: 2.8rem; height: 2.8rem; animation-delay: .3s; }
    .campaign-coin-two { top: 5.9rem; right: clamp(4rem, 13vw, 14rem); width: 2rem; height: 2rem; animation-delay: 1.2s; }
    .campaign-leaf { right: clamp(9rem, 19vw, 21rem); bottom: 1.7rem; color: #b8d685; font-size: 1.65rem; transform: rotate(-28deg); animation: campaignLeafSway 3.6s ease-in-out infinite; }
    .page-intro-dark:has(.campaign-hero-art) h1, .page-intro-dark:has(.campaign-hero-art) p { position: relative; z-index: 1; }
    @keyframes campaignHandsFloat { 50% { transform: translateY(-12px) rotate(-3deg); } }
    @keyframes campaignHeartPulse { 50% { transform: translateY(-9px) scale(1.18); } }
    @keyframes campaignCoinFloat { 50% { transform: translateY(-12px) rotate(20deg); } }
    @keyframes campaignLeafSway { 50% { transform: translateY(-7px) rotate(-8deg); } }
    @media (max-width: 767.98px) { .campaign-hero-art { opacity: .35; } .campaign-hands { left: -.8rem; } .campaign-coin-one { right: -.7rem; } .campaign-coin-two, .campaign-leaf { display: none; } }
    @media (prefers-reduced-motion: reduce) { .campaign-hero-art * { animation: none !important; } }
CSS;

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5 mt-5">
    <!-- Hero Header -->
    <div class="text-center mb-5 mt-3 page-intro page-intro-dark">
        <div class="campaign-hero-art" aria-hidden="true">
            <span class="campaign-hands"><i class="bi bi-hand-index-thumb-fill"></i></span>
            <span class="campaign-heart"><i class="bi bi-heart-fill"></i></span>
            <span class="campaign-coin campaign-coin-one"><i class="bi bi-coin"></i></span>
            <span class="campaign-coin campaign-coin-two"><i class="bi bi-coin"></i></span>
            <span class="campaign-leaf"><i class="bi bi-leaf-fill"></i></span>
        </div>
        <h1 class="fw-bold text-brand-navy mb-2" style="color: #4E3629;">Support Inspiring Campaigns</h1>
        <p class="text-muted col-md-8 mx-auto">Make a direct impact. Your monetary or material donations help verified NGOs run critical community drives.</p>
    </div>

    <!-- Filters Bar Card -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-5 motion-card" style="background: var(--color-white);">
        <form method="GET" action="campaigns.php" class="row g-3">
            <!-- Search Text -->
            <div class="col-md-5">
                <label for="search" class="form-label small fw-semibold text-muted">Search Campaigns or NGOs</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control bg-light border-0" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="e.g. Food Relief, Green belt...">
                </div>
            </div>

            <!-- Category Filter -->
            <div class="col-md-3">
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

            <!-- Sort Filter -->
            <div class="col-md-2">
                <label for="sort" class="form-label small fw-semibold text-muted">Sort By</label>
                <select class="form-select bg-light border-0" id="sort" name="sort">
                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="most_funded" <?php echo $sort === 'most_funded' ? 'selected' : ''; ?>>Most Funded</option>
                    <option value="goal_desc" <?php echo $sort === 'goal_desc' ? 'selected' : ''; ?>>Highest Target</option>
                </select>
            </div>

            <!-- Filter Button -->
            <div class="col-md-2 d-grid align-items-end">
                <button type="submit" class="btn btn-brand-orange py-2 w-100 rounded-pill text-white fw-semibold" style="background-color: #BC5434; border: none; box-shadow: 0 10px 20px rgba(188, 84, 52, 0.15);">
                    Filter <i class="bi bi-funnel ms-1"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Campaigns Grid -->
    <div class="row g-4">
        <?php if (count($campaignsList) === 0): ?>
            <div class="col-12 text-center py-5">
                <img src="https://images.unsplash.com/photo-1594322436404-5a0526db4d13?auto=format&fit=crop&w=300&q=80" alt="No campaigns" class="rounded-4 opacity-50 mb-3" style="max-height: 150px;">
                <h4 class="text-muted fw-semibold">No Active Campaigns Found</h4>
                <p class="text-muted small">Try modifying your filter settings above.</p>
                <a href="campaigns.php" class="btn btn-sm btn-outline-navy mt-2" style="border: 1px solid #4E3629; color: #4E3629;">Clear Filters</a>
            </div>
        <?php else: ?>
            <?php foreach ($campaignsList as $camp): ?>
                <?php 
                $goalAmount = (float)$camp['goal_amount'];
                $raisedAmount = (float)$camp['raised_amount'];
                $percentRaised = $goalAmount > 0 ? round(($raisedAmount / $goalAmount) * 100) : 100;
                $percentRaised = min(100, $percentRaised);
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden motion-card" style="background: var(--color-white);">
                        <!-- Campaign Image -->
                        <div class="position-relative">
                            <img src="<?php echo htmlspecialchars(upload_url($camp['image'] ?? 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=600&q=80'), ENT_QUOTES, 'UTF-8'); ?>" 
                                 class="card-img-top motion-image" alt="Campaign cover" style="height: 200px; object-fit: cover;">
                            <span class="position-absolute top-0 end-0 bg-brand-orange text-white px-3 py-1 rounded-start-pill mt-3 fs-7 fw-semibold" style="background-color: #BC5434; font-size: 0.8rem;">
                                <?php echo htmlspecialchars($camp['category']); ?>
                            </span>
                        </div>
                        
                        <!-- Campaign Body -->
                        <div class="card-body p-4 d-flex flex-column">
                            <!-- NGO Info -->
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center text-white font-bold text-uppercase small" style="width: 30px; height: 30px; border: 1px solid #4E3629; background-color: #4E3629; font-size: 0.75rem;">
                                    <?php echo strtoupper(substr($camp['org_name'], 0, 2)); ?>
                                </div>
                                <span class="small text-muted fw-medium"><?php echo htmlspecialchars($camp['org_name']); ?></span>
                                <span class="ms-auto badge text-white fw-semibold border rounded-pill fs-8" style="background-color: #4E3629; border-color: #4E3629 !important; font-size: 0.75rem;">
                                    <i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($camp['ngo_city']); ?>
                                </span>
                            </div>
                            
                            <!-- Title -->
                            <h5 class="card-title fw-bold text-brand-navy mb-2" style="color: #4E3629; font-size: 1.1rem; line-height: 1.4;">
                                <?php echo htmlspecialchars($camp['title']); ?>
                            </h5>
                            
                            <!-- Description -->
                            <p class="card-text small text-muted text-truncate-3 mb-4 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                <?php echo htmlspecialchars($camp['description']); ?>
                            </p>
                            
                            <!-- Funding Progress Bar -->
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span>Raised: <strong>₹<?php echo number_format($raisedAmount, 2); ?></strong></span>
                                    <span>Goal: ₹<?php echo number_format($goalAmount, 0); ?></span>
                                </div>
                                <div class="progress animate-progress rounded-pill mb-4" style="height: 8px; background-color: #e9ecef;">
                                    <div class="progress-bar rounded-pill" role="progressbar" style="width: <?php echo $percentRaised; ?>%; background-color: #BC5434;" aria-valuenow="<?php echo $percentRaised; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    <i class="bi bi-heart-fill progress-marker" style="--marker-color: #BC5434;" aria-hidden="true"></i>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="small fw-semibold text-brand-orange" style="color: #BC5434; font-size: 0.85rem;"><?php echo $percentRaised; ?>% Funded</span>
                                    
                                    <!-- Link to Detail -->
                                    <a href="campaign-details.php?id=<?php echo $camp['id']; ?>" class="btn btn-sm btn-brand-orange rounded-pill px-4 fw-semibold text-white" style="background-color: #BC5434; border: none; font-size: 0.85rem;">
                                        Donate Now <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($totalCampaigns > $perPage): ?>
        <nav class="impact-pagination d-flex justify-content-center mt-5" aria-label="Campaign pages">
            <ul class="pagination pagination-lg mb-0">
                <li class="page-item <?php echo $currentPage === 1 ? 'disabled' : ''; ?>"><a class="page-link" href="<?php echo htmlspecialchars(campaignPageUrl(max(1, $currentPage - 1))); ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
                <?php for ($page = 1; $page <= $totalPages; $page++): ?>
                    <li class="page-item <?php echo $page === $currentPage ? 'active' : ''; ?>"><a class="page-link" href="<?php echo htmlspecialchars(campaignPageUrl($page)); ?>"><?php echo $page; ?></a></li>
                <?php endfor; ?>
                <li class="page-item <?php echo $currentPage === $totalPages ? 'disabled' : ''; ?>"><a class="page-link" href="<?php echo htmlspecialchars(campaignPageUrl(min($totalPages, $currentPage + 1))); ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
