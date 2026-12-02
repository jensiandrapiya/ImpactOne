<?php
/**
 * ImpactOne — Donor Active Campaigns
 * Campaigns available for donation
 */
require_once __DIR__ . '/../config/app.php';
require_donor();

$userId = $_SESSION['user_id'];

// Handle filters
$categoryFilter = $_GET['category'] ?? '';
$searchFilter = $_GET['search'] ?? '';

// Fetch active campaigns
try {
    $sql = "
        SELECT c.*, n.org_name, n.logo, n.city,
               (SELECT COUNT(*) FROM donations WHERE campaign_id = c.id) as donations_count
        FROM campaigns c
        JOIN ngos n ON c.ngo_id = n.id
        WHERE c.status = 'active'
    ";
    
    $params = [];
    
    if ($categoryFilter) {
        $sql .= " AND c.category = ?";
        $params[] = $categoryFilter;
    }
    
    if ($searchFilter) {
        $sql .= " AND (c.title LIKE ? OR n.org_name LIKE ?)";
        $params[] = "%$searchFilter%";
        $params[] = "%$searchFilter%";
    }
    
    $sql .= " ORDER BY c.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $campaigns = $stmt->fetchAll();
    
    // Get categories for filter
    $categories = $pdo->query("SELECT DISTINCT category FROM campaigns WHERE status = 'active' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
    
} catch (Exception $e) {
    error_log("Error fetching campaigns: " . $e->getMessage());
    $campaigns = [];
    $categories = [];
}

$pageTitle = 'ImpactOne | Active Campaigns';
$pageStyles = <<<'CSS'
    .campaign-card {
        transition: transform 0.2s ease;
    }
    .campaign-card:hover {
        transform: translateY(-4px);
    }
CSS;
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-0">Active Campaigns</h2>
            <p class="text-muted mb-0 small">Support causes that matter to you</p>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card-custom p-3 mb-4">
        <div class="row g-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search campaigns or NGOs..." 
                       value="<?php echo htmlspecialchars($searchFilter); ?>">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $categoryFilter === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
        </div>
    </div>
    
    <?php if (empty($campaigns)): ?>
        <div class="card-custom p-5 text-center">
            <i class="bi bi-gift fs-1 text-muted mb-3"></i>
            <h5 class="fw-bold mb-2">No Active Campaigns</h5>
            <p class="text-muted mb-4">Check back later for new fundraising campaigns</p>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($campaigns as $campaign): ?>
                <div class="col-lg-6 col-xl-4">
                    <div class="card-custom campaign-card h-100">
                        <?php if ($campaign['image']): ?>
                            <img src="<?php echo htmlspecialchars(upload_url($campaign['image']), ENT_QUOTES, 'UTF-8'); ?>" 
                                 alt="<?php echo htmlspecialchars($campaign['title']); ?>" 
                                 class="card-img-top" style="height: 180px; object-fit: cover;"
                                 onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&amp;fit=crop&amp;w=600&amp;q=80';">
                        <?php endif; ?>
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <?php if ($campaign['logo']): ?>
                                    <img src="<?php echo htmlspecialchars($campaign['logo']); ?>" 
                                         alt="<?php echo htmlspecialchars($campaign['org_name']); ?>" 
                                         width="32" height="32" class="rounded-circle">
                                <?php endif; ?>
                                <div>
                                    <small class="text-muted"><?php echo htmlspecialchars($campaign['org_name']); ?></small>
                                    <div class="fw-bold"><?php echo htmlspecialchars($campaign['title']); ?></div>
                                </div>
                            </div>
                            
                            <span class="badge bg-primary mb-2"><?php echo htmlspecialchars($campaign['category']); ?></span>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>₹<?php echo number_format($campaign['raised_amount']); ?> raised</span>
                                    <span>₹<?php echo number_format($campaign['goal_amount']); ?> goal</span>
                                </div>
                                <?php $percent = ($campaign['goal_amount'] > 0) ? ($campaign['raised_amount'] / $campaign['goal_amount']) * 100 : 0; ?>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-success" style="width: <?php echo min($percent, 100); ?>%"></div>
                                </div>
                                <div class="text-muted small mt-1"><?php echo round($percent, 1); ?>% funded</div>
                            </div>
                            
                            <div class="d-flex justify-content-between text-muted small mb-3">
                                <span><i class="bi bi-people-fill me-1"></i><?php echo $campaign['donations_count']; ?> donations</span>
                                <span><i class="bi bi-geo-alt-fill me-1"></i><?php echo htmlspecialchars($campaign['city']); ?></span>
                            </div>
                            
                            <a href="donate-now.php?campaign_id=<?php echo $campaign['id']; ?>" class="btn btn-success w-100">
                                <i class="bi bi-heart-fill me-2"></i>Donate Now
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
