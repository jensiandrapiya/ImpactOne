<?php
/**
 * ImpactOne — Dashboard Header Component
 * Provides head tags, modern dashboard sidebar layout wrapper, and top search/user bar.
 */
require_once __DIR__ . '/../config/app.php';

// Get current role context
$role = null;
$userId = null;
$userName = 'User';
$userAvatar = null;

if (is_admin_logged_in()) {
    $role = 'admin';
    $userId = $_SESSION['admin_id'];
    $userName = $_SESSION['admin_name'];
} elseif (is_ngo_logged_in()) {
    $role = 'ngo';
    $userId = $_SESSION['ngo_id'];
    $userName = $_SESSION['ngo_name'];
} elseif (is_user_logged_in()) {
    $role = get_user_role(); // 'volunteer' or 'donor'
    $userId = $_SESSION['user_id'];
    $userName = $_SESSION['user_name'];
}

// Fetch unread notifications count
$unreadCount = 0;
if ($userId && $role) {
    try {
        $dbRole = ($role === 'volunteer' || $role === 'donor') ? 'user' : $role;
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE recipient_id = ? AND recipient_type = ? AND is_read = 0");
        $stmt->execute([$userId, $dbRole]);
        $unreadCount = $stmt->fetchColumn();
    } catch (Exception $e) {
        error_log("Failed to load notifications: " . $e->getMessage());
    }
}

// Set default page title if empty
if (!isset($pageTitle) || trim($pageTitle) === '') {
    $pageTitle = 'ImpactOne Dashboard';
}

// Determine base URL path for links
$docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
$includesDir = str_replace('\\', '/', __DIR__);
$relativePath = str_replace($docRoot, '', $includesDir);
$relativePath = '/' . ltrim($relativePath, '/');
$projectRoot = dirname($relativePath);
$rootUrl = $projectRoot === '/' ? '' : rtrim($projectRoot, '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" type="image/png" href="<?php echo $rootUrl; ?>/assets/images/logo.png">
    <link rel="apple-touch-icon" href="<?php echo $rootUrl; ?>/assets/images/logo.png">
    
    <!-- Google Font: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Bootstrap Icons CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo $rootUrl; ?>/assets/css/animations.css">
    
    <style>
        :root {
            --color-navy: #4E3629;
            --color-navy-soft: rgba(78, 54, 41, 0.05);
            --color-green: #B97A57;
            --color-green-soft: rgba(185, 122, 87, 0.1);
            --color-orange: #BC5434;
            --color-orange-soft: rgba(188, 84, 52, 0.1);
            --color-bg: #FAF6EE;
            --color-sidebar: #2C1E17;
            --color-white: #FFFFFF;
            --color-text: #2F1F17;
            --color-text-muted: #70635C;
            --border-soft: rgba(15, 23, 42, 0.06);
            --radius-lg: 1rem;
            --radius-md: 0.75rem;
            --transition-fast: 0.2s ease;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background:
                radial-gradient(circle at 84% 8%, rgba(185, 122, 87, 0.18), transparent 22rem),
                radial-gradient(circle at 24% 82%, rgba(188, 84, 52, 0.11), transparent 24rem),
                var(--color-bg);
            color: var(--color-text);
            overflow-x: hidden;
            margin: 0;
            padding: 0;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
            width: 100vw;
        }

        /* Sidebar Styling */
        .dashboard-sidebar {
            width: 280px;
            background:
                radial-gradient(circle at 18% 8%, rgba(255, 255, 255, 0.12), transparent 12rem),
                linear-gradient(160deg, #2C1E17 0%, #3A251B 50%, #211510 100%);
            color: rgba(255, 255, 255, 0.8);
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: 14px 0 35px rgba(44, 30, 23, 0.16);
        }

        .sidebar-brand {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: var(--color-white);
            background: linear-gradient(90deg, rgba(255,255,255,0.05), transparent);
        }

        .sidebar-brand .brand-title {
            font-weight: 700;
            font-size: 1.25rem;
            letter-spacing: -0.02em;
        }

        .sidebar-menu {
            list-style: none;
            padding: 1.5rem 0.75rem;
            margin: 0;
            flex-grow: 1;
            overflow-y: auto;
        }

        .sidebar-menu-item {
            margin-bottom: 0.25rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 0.8rem 1rem;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            border-radius: var(--radius-md);
            font-weight: 500;
            font-size: 0.95rem;
            border: 1px solid transparent;
            transition: transform var(--transition-fast), background-color var(--transition-fast), box-shadow var(--transition-fast), color var(--transition-fast);
        }

        .sidebar-link:hover {
            background-color: rgba(255, 255, 255, 0.08);
            color: var(--color-white);
            transform: translateX(4px);
        }

        .sidebar-link.active {
            background: linear-gradient(135deg, #C98A66, #B96745);
            color: var(--color-white);
            border-color: rgba(255, 255, 255, 0.18);
            box-shadow: 0 8px 0 rgba(111, 55, 35, 0.55), 0 14px 20px rgba(0, 0, 0, 0.2);
            transform: translateY(-2px);
        }

        .sidebar-user {
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(0, 0, 0, 0.15);
        }

        /* Main Content Container */
        .dashboard-main {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-width: 0; /* Prevents flex items from overflowing */
            position: relative;
            isolation: isolate;
        }

        /* Top Bar Styling */
        .dashboard-topbar {
            background: rgba(255, 253, 249, 0.85);
            backdrop-filter: blur(18px);
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
            border-bottom: 1px solid rgba(78, 54, 41, 0.08);
            box-shadow: 0 5px 22px rgba(78, 54, 41, 0.04);
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .topbar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--color-navy);
            cursor: pointer;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .notification-btn {
            position: relative;
            background: none;
            border: none;
            font-size: 1.35rem;
            color: var(--color-text-muted);
            cursor: pointer;
            padding: 0.25rem;
            transition: color var(--transition-fast);
        }

        .notification-btn:hover {
            color: var(--color-navy);
        }

        .notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: var(--color-orange);
            border: 1px solid var(--color-white);
        }

        .user-dropdown-toggle {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.35rem 0.75rem;
            border-radius: 99px;
            transition: background var(--transition-fast);
        }

        .user-dropdown-toggle:hover {
            background-color: var(--color-navy-soft);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            background: linear-gradient(135deg, #F6E2D5, #E8B794);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #563322;
            font-weight: 600;
            border: 2px solid rgba(255, 255, 255, 0.95);
            box-shadow: 0 5px 12px rgba(78, 54, 41, 0.18);
        }

        /* Dashboard Cards & Layout Styles */
        .dashboard-content {
            padding: 2rem;
            flex-grow: 1;
            position: relative;
        }

        .dashboard-content::before,
        .dashboard-content::after {
            content: '';
            position: fixed;
            z-index: -1;
            border-radius: 50%;
            pointer-events: none;
            filter: blur(2px);
        }

        .dashboard-content::before {
            width: 17rem;
            height: 17rem;
            top: 7rem;
            right: -6rem;
            background: radial-gradient(circle, rgba(185, 122, 87, 0.15), transparent 68%);
        }

        .dashboard-content::after {
            width: 20rem;
            height: 20rem;
            bottom: -8rem;
            left: 16rem;
            background: radial-gradient(circle, rgba(188, 84, 52, 0.09), transparent 67%);
        }

        .card-custom {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, rgba(255,255,255,0.98), rgba(255,250,244,0.92));
            border: 1px solid rgba(255, 255, 255, 0.88);
            border-radius: var(--radius-lg);
            box-shadow: 0 4px 0 rgba(92, 55, 38, 0.08), 0 16px 30px rgba(78, 54, 41, 0.10);
            transition: transform 0.25s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.25s ease;
        }

        .card-custom::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(120deg, rgba(255,255,255,0.5), transparent 33%);
            pointer-events: none;
        }

        .card-custom:hover {
            transform: translateY(-6px) rotateX(1deg);
            box-shadow: 0 9px 0 rgba(92, 55, 38, 0.07), 0 24px 38px rgba(78, 54, 41, 0.16);
        }

        .card-custom.stat-card:hover {
            transform: translateY(-6px) rotateX(1deg);
        }

        .stat-card {
            padding: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 116px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8), 0 7px 12px rgba(78, 54, 41, 0.12);
            transform: rotate(-5deg);
            transition: transform 0.25s ease;
        }

        .card-custom:hover .stat-icon {
            transform: rotate(5deg) scale(1.08);
        }

        .dashboard-hero-card {
            background:
                radial-gradient(circle at 88% 18%, rgba(255,255,255,0.16), transparent 13rem),
                linear-gradient(135deg, #2C1E17, #4E3629 58%, #7A4631) !important;
            border-color: rgba(255, 255, 255, 0.22);
            box-shadow: 0 7px 0 rgba(57, 31, 21, 0.42), 0 20px 35px rgba(78, 54, 41, 0.22);
            color: #fff;
        }

        .dashboard-hero-card::before {
            background: linear-gradient(115deg, rgba(255,255,255,0.18), transparent 36%);
        }

        .dashboard-hero-card .hero-subtitle {
            color: rgba(255, 255, 255, 0.82) !important;
        }

        .dashboard-content > * {
            animation: dashboardRise 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .dashboard-content > *:nth-child(2) { animation-delay: 0.08s; }
        .dashboard-content > *:nth-child(3) { animation-delay: 0.16s; }

        @keyframes dashboardRise {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* Mobile Sidebar Drawer Overlay */
        @media (max-width: 991.98px) {
            .dashboard-sidebar {
                position: fixed;
                left: -280px;
                top: 0;
                bottom: 0;
                height: 100vh;
            }

            .dashboard-sidebar.show {
                left: 0;
            }

            .topbar-toggle {
                display: block;
            }

            .dashboard-topbar {
                padding: 0 1rem;
            }
        }
    </style>
    <style>
        <?php echo $pageStyles ?? ''; ?>
    </style>
</head>
<body>

<div class="dashboard-container">
    
    <!-- Sidebar Included dynamically here -->
    <?php 
    // Pass current file and role to the sidebar component
    $activePage = basename($_SERVER['PHP_SELF']);
    $dashboardRole = $role;
    include __DIR__ . '/dashboard-sidebar.php'; 
    ?>

    <div class="dashboard-main">
        <!-- Topbar -->
        <header class="dashboard-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="topbar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
                    <i class="bi bi-justify"></i>
                </button>
                <h1 class="h4 mb-0 fw-bold text-brand-navy" style="font-size: 1.25rem;"><?php echo htmlspecialchars(str_replace('ImpactOne | ', '', $pageTitle)); ?></h1>
            </div>
            
            <div class="topbar-actions">
                <!-- Notifications Bell -->
                <a href="<?php echo $rootUrl; ?>/notifications.php" class="notification-btn" title="Notifications">
                    <i class="bi bi-bell"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="notification-badge"></span>
                    <?php endif; ?>
                </a>

                <!-- User Account Dropdown -->
                <div class="dropdown">
                    <button class="user-dropdown-toggle dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($userName, 0, 1)); ?>
                        </div>
                        <div class="text-start d-none d-sm-block">
                            <div class="fw-semibold text-brand-navy" style="font-size: 0.85rem; line-height: 1.2;"><?php echo htmlspecialchars($userName); ?></div>
                            <div class="text-muted text-uppercase" style="font-size: 0.7rem; font-weight: 600;"><?php echo htmlspecialchars($role); ?></div>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-4 p-2 mt-2" style="min-width: 200px;">
                        <li>
                            <a class="dropdown-item rounded-3 py-2 px-3 small" href="<?php echo $rootUrl; ?>/<?php echo $role; ?>/profile.php">
                                <i class="bi bi-person me-2"></i> My Profile
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item rounded-3 py-2 px-3 small" href="<?php echo $rootUrl; ?>/index.php">
                                <i class="bi bi-globe me-2"></i> Visit Main Site
                            </a>
                        </li>
                        <li><hr class="dropdown-divider bg-light"></li>
                        <li>
                            <a class="dropdown-item text-danger rounded-3 py-2 px-3 small" href="<?php echo $rootUrl; ?>/login.php?logout=true">
                                <i class="bi bi-box-arrow-right me-2"></i> Log Out
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Main Workspace Area -->
        <main class="dashboard-content">
            <!-- Flash Alert Injections -->
            <?php 
            $flash = get_flash_message();
            if ($flash): 
            ?>
                <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'danger' : ($flash['type'] === 'success' ? 'success' : 'info'); ?> alert-dismissible fade show rounded-4 mb-4 shadow-sm border-0" role="alert">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi <?php echo $flash['type'] === 'error' ? 'bi-x-circle-fill text-danger' : ($flash['type'] === 'success' ? 'bi-check-circle-fill text-success' : 'bi-info-circle-fill text-info'); ?> fs-5"></i>
                        <span class="small fw-medium"><?php echo htmlspecialchars($flash['text']); ?></span>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
