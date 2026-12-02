<?php
/**
 * ImpactOne — Dashboard Sidebar Component
 * Renders role-specific sidebar navigation links dynamically.
 */
// Define links for Volunteer
$volunteerLinks = [
    ['label' => 'Dashboard', 'file' => 'dashboard.php', 'icon' => 'bi-speedometer2'],
    ['label' => 'My Profile', 'file' => 'profile.php', 'icon' => 'bi-person-circle'],
    ['label' => 'Available Events', 'file' => 'available-events.php', 'icon' => 'bi-calendar-check'],
    ['label' => 'Joined Events', 'file' => 'joined-events.php', 'icon' => 'bi-calendar2-heart'],
    ['label' => 'Service Hours', 'file' => 'service-hours.php', 'icon' => 'bi-clock-history'],
    ['label' => 'Certificates', 'file' => 'certificates.php', 'icon' => 'bi-patch-check-fill'],
    ['label' => 'Leaderboard', 'file' => 'leaderboard.php', 'icon' => 'bi-trophy']
];

// Define links for NGO
$ngoLinks = [
    ['label' => 'Dashboard', 'file' => 'dashboard.php', 'icon' => 'bi-speedometer2'],
    ['label' => 'NGO Profile', 'file' => 'profile.php', 'icon' => 'bi-building-fill'],
    ['label' => 'Create Event', 'file' => 'create-event.php', 'icon' => 'bi-calendar-plus'],
    ['label' => 'Manage Events', 'file' => 'manage-events.php', 'icon' => 'bi-calendar-event'],
    ['label' => 'Manage Volunteers', 'file' => 'manage-volunteers.php', 'icon' => 'bi-people-fill'],
    ['label' => 'Create Campaign', 'file' => 'create-campaign.php', 'icon' => 'bi-gift-fill'],
    ['label' => 'Manage Campaigns', 'file' => 'manage-campaigns.php', 'icon' => 'bi-list-task'],
    ['label' => 'Manage Donations', 'file' => 'manage-donations.php', 'icon' => 'bi-cash-stack'],
    ['label' => 'Reports', 'file' => 'reports.php', 'icon' => 'bi-file-earmark-bar-graph']
];

// Define links for Donor
$donorLinks = [
    ['label' => 'Dashboard', 'file' => 'dashboard.php', 'icon' => 'bi-speedometer2'],
    ['label' => 'Active Campaigns', 'file' => 'active-campaigns.php', 'icon' => 'bi-gift'],
    ['label' => 'Donate Now', 'file' => 'donate-now.php', 'icon' => 'bi-credit-card'],
    ['label' => 'Donation History', 'file' => 'donation-history.php', 'icon' => 'bi-clock-history'],
    ['label' => 'Receipts', 'file' => 'receipts.php', 'icon' => 'bi-receipt-cutoff']
];

// Define links for Admin
$adminLinks = [
    ['label' => 'Dashboard', 'file' => 'dashboard.php', 'icon' => 'bi-speedometer2'],
    ['label' => 'User Management', 'file' => 'user-management.php', 'icon' => 'bi-person-gear'],
    ['label' => 'Volunteer Details', 'file' => 'volunteer-details.php', 'icon' => 'bi-people-fill'],
    ['label' => 'NGO Verification', 'file' => 'ngo-verification.php', 'icon' => 'bi-shield-check'],
    ['label' => 'Event Management', 'file' => 'event-management.php', 'icon' => 'bi-calendar-check'],
    ['label' => 'Campaign Management', 'file' => 'campaign-management.php', 'icon' => 'bi-coin'],
    ['label' => 'Donation Reports', 'file' => 'donation-reports.php', 'icon' => 'bi-file-earmark-spreadsheet'],
    ['label' => 'Impact & Transparency', 'file' => 'analytics.php', 'icon' => 'bi-graph-up-arrow'],
    ['label' => 'Notifications', 'file' => 'notifications.php', 'icon' => 'bi-bell-fill']
];

// Map links based on current logged in role
$currentLinks = [];
if ($dashboardRole === 'volunteer') {
    $currentLinks = $volunteerLinks;
} elseif ($dashboardRole === 'ngo') {
    $currentLinks = $ngoLinks;
} elseif ($dashboardRole === 'donor') {
    $currentLinks = $donorLinks;
} elseif ($dashboardRole === 'admin') {
    $currentLinks = $adminLinks;
}

// Generate base URLs for links
$docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
$includesDir = str_replace('\\', '/', __DIR__);
$relativePath = str_replace($docRoot, '', $includesDir);
$relativePath = '/' . ltrim($relativePath, '/');
$projectRoot = dirname($relativePath);
$rootUrl = $projectRoot === '/' ? '' : rtrim($projectRoot, '/');
?>

<aside class="dashboard-sidebar" id="dashboardSidebar">
    <!-- Brand Logo -->
    <a href="<?php echo $rootUrl; ?>/index.php" class="sidebar-brand">
        <img src="<?php echo $rootUrl; ?>/assets/images/logo.png" alt="ImpactOne" width="36" height="36" onerror="this.src='https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=40&q=80'">
        <span class="sidebar-brand brand-copy">
            <span class="brand-title">ImpactOne</span>
        </span>
    </a>

    <!-- Navigation Menu Items -->
    <ul class="sidebar-menu">
        <?php foreach ($currentLinks as $link): ?>
            <?php 
            $isActive = ($activePage === $link['file']);
            $targetUrl = $rootUrl . '/' . $dashboardRole . '/' . $link['file'];
            ?>
            <li class="sidebar-menu-item">
                <a href="<?php echo $targetUrl; ?>" class="sidebar-link<?php echo $isActive ? ' active' : ''; ?>">
                    <i class="bi <?php echo $link['icon']; ?> fs-5"></i>
                    <span><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <!-- Quick logout sidebar footer -->
    <div class="sidebar-user text-white-50 small">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-shield-lock-fill text-brand-green"></i>
                <span class="text-truncate" style="max-width: 140px;"><?php echo htmlspecialchars($userName); ?></span>
            </div>
            <a href="<?php echo $rootUrl; ?>/login.php?logout=true" class="text-white-50 hover-text-white" title="Logout">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </div>
</aside>
