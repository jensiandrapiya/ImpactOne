<?php
/**
 * ImpactOne - NGO Directory (ngo-list.php)
 * Lists verified NGOs with search and filter controls.
 */
require_once __DIR__ . '/config/app.php';

// Fetch unique cities and focus categories for filter lists
$cities = ['Noida', 'Delhi', 'Mumbai', 'Bangalore'];
$categories = ['Environment', 'Hunger Relief', 'Education', 'Healthcare'];

// Read GET parameters
$search = trim($_GET['q'] ?? '');
$city = trim($_GET['city'] ?? '');
$category = trim($_GET['category'] ?? '');

// Build filtered SQL query
$sql = "SELECT * FROM ngos WHERE verification_status = 'verified'";
$params = [];

if ($search !== '') {
    $sql .= " AND (org_name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($city !== '') {
    $sql .= " AND city = ?";
    $params[] = $city;
}
if ($category !== '') {
    $sql .= " AND (description LIKE ? OR org_name LIKE ?)";
    $params[] = "%$category%";
    $params[] = "%$category%";
}

$sql .= " ORDER BY impact_score DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ngos = $stmt->fetchAll();

// Show three NGO cards at a time while keeping the active filters in the URL.
$perPage = 3;
$totalNgos = count($ngos);
$totalPages = max(1, (int) ceil($totalNgos / $perPage));
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$currentPage = min($currentPage, $totalPages);
$ngos = array_slice($ngos, ($currentPage - 1) * $perPage, $perPage);

function ngoPageUrl(int $page): string {
    $query = $_GET;
    $query['page'] = $page;
    return 'ngo-list.php?' . http_build_query($query);
}

$pageTitle = "ImpactOne | NGO Directory";
$pageStyles = <<<'CSS'
        body {
            background-color: var(--color-bg-light);
        }
        .hero-banner-list {
            background: linear-gradient(135deg, rgba(78, 54, 41, 0.95) 0%, rgba(8, 33, 71, 0.95) 100%);
            padding: 5rem 0 3rem 0;
            color: var(--color-white);
            position: relative;
            overflow: hidden;
            border-bottom-left-radius: 2rem;
            border-bottom-right-radius: 2rem;
        }
        .hero-bg-shapes {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 80% 20%, rgba(185, 122, 87, 0.15) 0%, transparent 40%);
            z-index: 0;
        }
        .ngo-verified-art {
            position: absolute;
            top: 50%;
            right: clamp(1.5rem, 7vw, 8rem);
            z-index: 1;
            width: min(31vw, 390px);
            height: 245px;
            pointer-events: none;
            transform: translateY(-60%);
        }
        .ngo-verified-art > * { position: absolute; display: grid; place-items: center; }
        .ngo-verified-orbit { inset: 14% 4% 8%; border: 1px solid rgba(188, 222, 154, .28); border-radius: 50%; transform: rotateX(66deg) rotateZ(-12deg); animation: ngoArtOrbit 9s linear infinite; }
        .ngo-verified-orbit::after { content: ''; width: 74%; height: 74%; border: 1px solid rgba(246, 193, 143, .2); border-radius: 50%; }
        .ngo-verified-shield { top: 44px; left: 50%; width: 126px; height: 145px; border: 3px solid rgba(255, 249, 241, .65); border-radius: 45% 45% 42% 42% / 30% 30% 65% 65%; color: #fff9f1; background: linear-gradient(145deg, #5da96d, #197044 60%, #0e4b31); box-shadow: inset 10px 10px 17px rgba(255,255,255,.24), inset -12px -12px 18px rgba(4,47,27,.3), 17px 21px 0 rgba(9, 50, 34, .55), 0 22px 30px rgba(0,0,0,.25); transform: translateX(-50%) rotateY(-13deg); animation: ngoShieldFloat 5.6s ease-in-out infinite; }
        .ngo-verified-shield i { font-size: 4.4rem; filter: drop-shadow(0 6px 3px rgba(0,0,0,.2)); }
        .ngo-people-token { top: 28px; left: 6px; width: 75px; height: 75px; border: 1px solid rgba(255,249,241,.38); border-radius: 1.25rem; color: #fff9f1; background: linear-gradient(145deg, #6a9e73, #254c3b); box-shadow: inset 6px 6px 10px rgba(255,255,255,.18), inset -7px -7px 11px rgba(7,35,23,.28), 0 13px 18px rgba(0,0,0,.2); transform: rotate(-8deg); animation: ngoTokenFloat 4.6s ease-in-out .4s infinite; }
        .ngo-people-token i { font-size: 2.3rem; filter: drop-shadow(0 5px 3px rgba(0,0,0,.22)); }
        .ngo-trust-token { right: 4px; top: 21px; width: 69px; height: 69px; border: 1px solid rgba(255,249,241,.38); border-radius: 1.1rem; color: #fff9f1; background: linear-gradient(145deg, #d18a65, #7b432d); box-shadow: inset 6px 6px 10px rgba(255,255,255,.18), inset -7px -7px 11px rgba(75,31,18,.28), 0 13px 18px rgba(0,0,0,.2); transform: rotate(10deg); animation: ngoTokenFloat 5s ease-in-out 1.1s infinite; }
        .ngo-trust-token i { font-size: 2rem; filter: drop-shadow(0 5px 3px rgba(0,0,0,.22)); }
        .ngo-art-heart { right: 24px; bottom: 30px; width: 47px; height: 47px; border-radius: 50%; color: #fff9f1; background: linear-gradient(145deg, #ed9077, #b44935); box-shadow: inset 5px 5px 8px rgba(255,255,255,.22), 0 10px 16px rgba(0,0,0,.22); animation: ngoHeartPulse 2.3s ease-in-out infinite; }
        .ngo-art-heart i { font-size: 1.4rem; }
        .ngo-art-leaf { left: 36px; bottom: 27px; color: #b8d685; font-size: 2.25rem; filter: drop-shadow(0 7px 5px rgba(0,0,0,.22)); transform: rotate(-26deg); animation: ngoLeafSway 4s ease-in-out infinite; }
        @keyframes ngoShieldFloat { 50% { transform: translate(-50%, -13px) rotateY(8deg); } }
        @keyframes ngoTokenFloat { 50% { transform: translateY(-12px) rotate(3deg); } }
        @keyframes ngoArtOrbit { to { transform: rotateX(66deg) rotateZ(348deg); } }
        @keyframes ngoHeartPulse { 50% { transform: translateY(-8px) scale(1.16); } }
        @keyframes ngoLeafSway { 50% { transform: translate(5px, -7px) rotate(-8deg); } }
        @media (max-width: 991.98px) { .ngo-verified-art { right: -1.5rem; opacity: .35; } }
        @media (max-width: 575.98px) { .ngo-verified-art { display: none; } }
        @media (prefers-reduced-motion: reduce) { .ngo-verified-art * { animation: none !important; } }
        .filter-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 1.25rem;
            box-shadow: 0 10px 25px -5px rgba(78, 54, 41, 0.05);
            margin-top: -2.5rem;
            position: relative;
            z-index: 10;
        }
        .ngo-card {
            border: 1px solid rgba(226, 232, 240, 0.8) !important;
            border-radius: 1.25rem !important;
            overflow: hidden;
            transition: all var(--transition-speed) cubic-bezier(0.165, 0.84, 0.44, 1);
            background-color: var(--color-white);
        }
        .ngo-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 25px -5px rgba(78, 54, 41, 0.06), 0 10px 10px -5px rgba(78, 54, 41, 0.02) !important;
        }
        .logo-wrapper {
            width: 70px;
            height: 70px;
            border-radius: 1rem;
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, 0.8);
            background-color: var(--color-white);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .logo-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .badge-focus {
            background-color: rgba(185, 122, 87, 0.1);
            color: var(--color-green);
            font-weight: 600;
        }
        .badge-city {
            background-color: rgba(78, 54, 41, 0.06);
            color: var(--color-navy);
            font-weight: 600;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--color-green) !important;
            box-shadow: 0 0 0 0.25rem rgba(185, 122, 87, 0.1) !important;
        }
CSS;

include 'includes/header.php';
?>

<!-- Hero Banner -->
<section class="hero-banner-list position-relative">
    <div class="hero-bg-shapes"></div>
    <div class="ngo-verified-art" aria-hidden="true">
        <span class="ngo-verified-orbit"></span>
        <span class="ngo-people-token"><i class="bi bi-people-fill"></i></span>
        <span class="ngo-verified-shield"><i class="bi bi-patch-check-fill"></i></span>
        <span class="ngo-trust-token"><i class="bi bi-heart-fill"></i></span>
        <span class="ngo-art-heart"><i class="bi bi-heart-fill"></i></span>
        <span class="ngo-art-leaf"><i class="bi bi-leaf-fill"></i></span>
    </div>
    <div class="container position-relative z-1 py-4 text-center text-lg-start">
        <div class="row align-items-center">
            <div class="col-lg-8 page-intro page-intro-light">
                <h1 class="display-5 fw-extrabold mb-2" style="font-family: var(--font-heading);">Verified NGO Partners</h1>
                <p class="lead opacity-75 mb-0" style="font-size: 1.1rem;">Discover and connect with trusted non-profit organizations working transparently in your community.</p>
            </div>
        </div>
    </div>
</section>

<!-- Filter Toolbar -->
<section class="container mb-5">
    <div class="filter-card p-4 motion-card">
        <form method="GET" action="ngo-list.php">
            <div class="row g-3">
                <!-- Search Input -->
                <div class="col-lg-5 col-md-12">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, key mission statement...">
                    </div>
                </div>
                
                <!-- City Filter -->
                <div class="col-lg-3 col-md-6">
                    <select class="form-select" name="city">
                        <option value="">All Cities</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?php echo $c; ?>" <?php echo $city === $c ? 'selected' : ''; ?>><?php echo $c; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Category Filter -->
                <div class="col-lg-3 col-md-6">
                    <select class="form-select" name="category">
                        <option value="">All Impact Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat; ?>" <?php echo $category === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Submit / Reset Buttons -->
                <div class="col-lg-1 col-md-12 text-end">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-brand-success w-100 rounded-pill py-2 fw-semibold text-white shadow-sm">Filter</button>
                        <?php if ($search !== '' || $city !== '' || $category !== ''): ?>
                            <a href="ngo-list.php" class="btn btn-outline-secondary rounded-pill py-2 px-3" title="Reset Filters"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<!-- NGO Directory Grid -->
<main class="container py-3 mb-5">
    <div class="row g-4">
        <?php if (count($ngos) > 0): ?>
            <?php foreach ($ngos as $ngo): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 ngo-card shadow-sm p-4 d-flex flex-column justify-content-between">
                        <div>
                            <!-- Header Area: Logo, Name & Badges -->
                            <div class="d-flex align-items-center mb-3">
                                <div class="logo-wrapper me-3 shadow-sm">
                                    <img src="<?php echo htmlspecialchars($ngo['logo'] ?? 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=150&q=80'); ?>" alt="<?php echo htmlspecialchars($ngo['org_name']); ?> Logo" class="logo-img">
                                </div>
                                <div>
                                    <h5 class="fw-bold text-brand-navy mb-1" style="font-family: var(--font-heading);"><?php echo htmlspecialchars($ngo['org_name']); ?></h5>
                                    <span class="badge bg-light text-success border border-success-subtle rounded-pill py-1 px-2.5 small">
                                        <i class="bi bi-patch-check-fill me-1"></i> Verified Partner
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Tags and Locations -->
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge badge-city rounded-pill px-2.5 py-1.5"><i class="bi bi-geo-alt-fill text-brand-orange me-1"></i><?php echo htmlspecialchars($ngo['city']); ?></span>
                                <span class="badge badge-focus rounded-pill px-2.5 py-1.5"><i class="bi bi-star-fill text-brand-green me-1"></i>Impact Score: <?php echo htmlspecialchars($ngo['impact_score']); ?></span>
                            </div>

                            <!-- Description Snippet -->
                            <p class="text-brand-gray small mb-4" style="line-height: 1.6; min-height: 50px;">
                                <?php echo htmlspecialchars(substr($ngo['description'], 0, 140)) . (strlen($ngo['description']) > 140 ? '...' : ''); ?>
                            </p>
                        </div>
                        
                        <!-- Footer Actions -->
                        <div class="border-top pt-3 mt-auto">
                            <a href="ngo-details.php?id=<?php echo $ngo['id']; ?>" class="btn btn-brand-outline-navy w-100 rounded-pill py-2.5 fw-bold transition-all text-center">
                                View NGO Profile <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <!-- Zero State Container -->
            <div class="col-12 text-center py-5">
                <div class="card border-0 shadow-sm p-5 rounded-4 mx-auto" style="max-width: 500px; background-color: var(--color-white);">
                    <div class="icon-circle bg-light-orange text-brand-orange fs-1 mx-auto mb-4" style="width: 80px; height: 80px;">
                        <i class="bi bi-search-heart"></i>
                    </div>
                    <h3 class="fw-bold text-brand-navy mb-2" style="font-family: var(--font-heading);">No NGOs Found</h3>
                    <p class="text-brand-gray mb-4">We couldn't find any verified organisations matching your search. Try resetting the filters or altering query keywords.</p>
                    <a href="ngo-list.php" class="btn btn-brand-navy rounded-pill px-4 py-2.5 fw-bold text-white shadow-sm">Reset All Filters</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($totalNgos > $perPage): ?>
        <nav class="impact-pagination d-flex justify-content-center mt-5" aria-label="NGO directory pages">
            <ul class="pagination pagination-lg mb-0">
                <li class="page-item <?php echo $currentPage === 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="<?php echo htmlspecialchars(ngoPageUrl(max(1, $currentPage - 1))); ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a>
                </li>
                <?php for ($page = 1; $page <= $totalPages; $page++): ?>
                    <li class="page-item <?php echo $page === $currentPage ? 'active' : ''; ?>">
                        <a class="page-link" href="<?php echo htmlspecialchars(ngoPageUrl($page)); ?>"><?php echo $page; ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?php echo $currentPage === $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="<?php echo htmlspecialchars(ngoPageUrl(min($totalPages, $currentPage + 1))); ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
