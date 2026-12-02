<?php
/**
 * ImpactOne reusable header component.
 * Includes responsive navbar, global page metadata, and shared CSS.
 */

// Determine project root URL path so local assets work from any page location.
$docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
$includesDir = str_replace('\\', '/', __DIR__);
$relativePath = str_replace($docRoot, '', $includesDir);
$relativePath = '/' . ltrim($relativePath, '/');
$projectRoot = dirname($relativePath);
$rootUrl = $projectRoot === '/' ? '' : rtrim($projectRoot, '/');

// Determine current page file name for active menu highlighting.
$currentFile = basename($_SERVER['PHP_SELF']);
$isHomePage = ($currentFile === 'index.php');
$useDarkBoxTheme = !$isHomePage && ($currentFile !== 'about.php');

// Allow pages to override the title using $pageTitle before including header.php.
if (!isset($pageTitle) || !is_string($pageTitle) || trim($pageTitle) === '') {
    $pageTitle = 'ImpactOne | One Platform. Infinite Impact.';
}

// Navigation menu items.
$menuItems = [
    ['label' => 'Home', 'href' => $rootUrl . '/index.php', 'file' => 'index.php'],
    ['label' => 'About', 'href' => $rootUrl . '/about.php', 'file' => 'about.php'],
    ['label' => 'NGOs', 'href' => $rootUrl . '/ngo-list.php', 'file' => 'ngo-list.php'],
    ['label' => 'Events', 'href' => $rootUrl . '/events.php', 'file' => 'events.php'],
    ['label' => 'Campaigns', 'href' => $rootUrl . '/campaigns.php', 'file' => 'campaigns.php'],
    ['label' => 'Contact', 'href' => $rootUrl . '/contact.php', 'file' => 'contact.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" type="image/png" href="<?php echo $rootUrl; ?>/assets/images/logo.png">
    <link rel="apple-touch-icon" href="<?php echo $rootUrl; ?>/assets/images/logo.png">
    <meta name="description" content="ImpactOne is a premium community platform for NGOs, volunteers, and donors. One Platform. Infinite Impact.">
    <meta name="theme-color" content="#4E3629">

    <!-- Google Font: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Bootstrap Icons CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <!-- Shared motion styles -->
    <link rel="stylesheet" href="<?php echo $rootUrl; ?>/assets/css/animations.css">

    <!-- Shared Header & Footer Styles -->
    <style>
        :root {
            --color-navy: #4E3629;
            --color-navy-soft: rgba(78, 54, 41, 0.06);
            --color-green: #B97A57;
            --color-orange: #BC5434;
            --color-bg: #FAF6EE;
            --color-white: #FFFFFF;
            --color-text: #2F1F17;
            --color-text-muted: #70635C;
            --border-soft: rgba(78, 54, 41, 0.08);
            --transition-fast: 220ms ease;
            --transition-smooth: 320ms ease;
            --radius-lg: 1.45rem;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
            color: var(--color-text);
            background-color: var(--color-bg);
            overflow-x: hidden;
        }

        /* Listing-page pagination: matches the clean orange, separated controls. */
        .impact-pagination .pagination {
            gap: 0.85rem;
        }

        .impact-pagination .page-item + .page-item .page-link {
            margin-left: 0;
        }

        .impact-pagination .page-link {
            width: 4.4rem;
            height: 4.4rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            color: #17202A;
            background: #FFFFFF;
            border: 1px solid #E9ECEF;
            border-radius: 0.4rem !important;
            font-size: 1.25rem;
            font-weight: 500;
            box-shadow: none;
            transition: background-color 180ms ease, border-color 180ms ease, color 180ms ease;
        }

        .impact-pagination .page-link:hover,
        .impact-pagination .page-link:focus {
            color: #FFFFFF;
            background: #FF5426;
            border-color: #FF5426;
            box-shadow: none;
        }

        .impact-pagination .page-item.active .page-link {
            color: #FFFFFF;
            background: #FF5426;
            border-color: #FF5426;
        }

        .impact-pagination .page-item.disabled .page-link {
            color: #AEB5BC;
            background: #FFFFFF;
            border-color: #E9ECEF;
            opacity: 0.65;
        }

        @media (max-width: 575.98px) {
            .impact-pagination .pagination { gap: 0.45rem; }
            .impact-pagination .page-link { width: 3.15rem; height: 3.15rem; font-size: 1rem; }
        }

        /* Alternating light and dark canvas for public pages other than Home. */
        body.non-home-page {
            background-color: #FAF6EE;
            background-image:
                radial-gradient(circle at 88% 28rem, rgba(185, 122, 87, 0.30), transparent 18rem),
                radial-gradient(circle at 12% 62rem, rgba(19, 37, 30, 0.22), transparent 20rem),
                linear-gradient(180deg,
                    #FAF6EE 0,
                    #FAF6EE 27rem,
                    #13251E 47rem,
                    #13251E 68rem,
                    #FAF6EE 89rem,
                    #FAF6EE 100%);
            background-attachment: fixed;
            background-size: 125% 125%, 135% 135%, 100% 100%;
            animation: ambientPageShift 18s ease-in-out infinite alternate;
        }

        @keyframes ambientPageShift {
            from { background-position: 0 0, 100% 30%, 0 0; }
            to { background-position: 100% 18%, 0 68%, 0 0; }
        }

        /* Homepage-inspired orbit lines, used as a subtle background on inner pages. */
        .page-orbit-lines {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .page-orbit-lines span {
            position: absolute;
            display: block;
            width: clamp(22rem, 43vw, 42rem);
            aspect-ratio: 1;
            border: 1px solid rgba(47, 31, 23, 0.42);
            border-radius: 50%;
            box-shadow: inset 0 0 46px rgba(19, 37, 30, 0.14);
            transform: rotateX(66deg) rotateZ(-20deg);
            animation: pageOrbitLines 18s linear infinite;
        }

        .page-orbit-lines span:nth-child(1) { top: 8rem; right: -13rem; }
        .page-orbit-lines span:nth-child(2) { width: clamp(15rem, 28vw, 28rem); bottom: 7rem; left: -8rem; border-color: rgba(78, 54, 41, 0.38); animation-duration: 14s; animation-direction: reverse; }
        .page-orbit-lines span:nth-child(3) { width: clamp(10rem, 19vw, 19rem); top: 45%; right: 20%; border-style: dashed; border-color: rgba(19, 37, 30, 0.34); animation-duration: 11s; }

        body.non-home-page .page-orbit-lines ~ * {
            position: relative;
            z-index: 1;
        }

        @keyframes pageOrbitLines {
            from { transform: rotateX(66deg) rotateZ(-20deg) rotateY(0deg); }
            to { transform: rotateX(66deg) rotateZ(-20deg) rotateY(360deg); }
        }

        /* Full-width content sections alternate between the light and dark surfaces. */
        body.non-home-page main > section:nth-of-type(odd) {
            background:
                radial-gradient(circle at 85% 20%, rgba(185, 122, 87, 0.24), transparent 28%),
                linear-gradient(135deg, #13251E, #1D3028) !important;
            color: #FFF9F1;
        }

        body.non-home-page main > section:nth-of-type(odd) h1,
        body.non-home-page main > section:nth-of-type(odd) h2,
        body.non-home-page main > section:nth-of-type(odd) h3,
        body.non-home-page main > section:nth-of-type(odd) h4,
        body.non-home-page main > section:nth-of-type(odd) h5,
        body.non-home-page main > section:nth-of-type(odd) h6 {
            color: #FFF9F1;
        }

        body.non-home-page main > section:nth-of-type(odd) .text-muted {
            color: rgba(255, 249, 241, 0.76) !important;
        }

        /* Keep content boxes readable against a dark section surface. */
        body.non-home-page main > section:nth-of-type(odd) .card,
        body.non-home-page main > section:nth-of-type(odd) .summary-card,
        body.non-home-page main > section:nth-of-type(odd) .feature-card,
        body.non-home-page main > section:nth-of-type(odd) .step-card,
        body.non-home-page main > section:nth-of-type(odd) .feature-box {
            background: #E9E7E2 !important;
            border: 1px solid rgba(255, 249, 241, 0.5) !important;
            box-shadow: 0 18px 34px rgba(0, 0, 0, 0.28) !important;
            color: #2F1F17;
        }

        body.non-home-page main > section:nth-of-type(odd) .card h1,
        body.non-home-page main > section:nth-of-type(odd) .card h2,
        body.non-home-page main > section:nth-of-type(odd) .card h3,
        body.non-home-page main > section:nth-of-type(odd) .card h4,
        body.non-home-page main > section:nth-of-type(odd) .card h5,
        body.non-home-page main > section:nth-of-type(odd) .card h6,
        body.non-home-page main > section:nth-of-type(odd) .summary-card h1,
        body.non-home-page main > section:nth-of-type(odd) .summary-card h2,
        body.non-home-page main > section:nth-of-type(odd) .summary-card h3,
        body.non-home-page main > section:nth-of-type(odd) .summary-card h4,
        body.non-home-page main > section:nth-of-type(odd) .summary-card h5,
        body.non-home-page main > section:nth-of-type(odd) .summary-card h6,
        body.non-home-page main > section:nth-of-type(odd) .feature-card h1,
        body.non-home-page main > section:nth-of-type(odd) .feature-card h2,
        body.non-home-page main > section:nth-of-type(odd) .feature-card h3,
        body.non-home-page main > section:nth-of-type(odd) .feature-card h4,
        body.non-home-page main > section:nth-of-type(odd) .feature-card h5,
        body.non-home-page main > section:nth-of-type(odd) .feature-card h6 {
            color: #2F1F17;
        }

        body.non-home-page main > section:nth-of-type(odd) .card .text-muted,
        body.non-home-page main > section:nth-of-type(odd) .summary-card .text-muted,
        body.non-home-page main > section:nth-of-type(odd) .feature-card .text-muted {
            color: #70635C !important;
        }

        body.non-home-page main > section:nth-of-type(even) {
            background: #FFFDF8 !important;
        }

        /* Dark card treatment used across public pages, except Home and About. */
        body.box-dark-theme .card,
        body.box-dark-theme .summary-card,
        body.box-dark-theme .feature-card,
        body.box-dark-theme .step-card,
        body.box-dark-theme .feature-box {
            background: #15251E !important;
            border: 1px solid rgba(255, 249, 241, 0.14) !important;
            box-shadow: 0 18px 34px rgba(5, 14, 10, 0.30) !important;
            color: #FFF9F1;
        }

        body.box-dark-theme .card h1,
        body.box-dark-theme .card h2,
        body.box-dark-theme .card h3,
        body.box-dark-theme .card h4,
        body.box-dark-theme .card h5,
        body.box-dark-theme .card h6,
        body.box-dark-theme .card .text-brand-navy,
        body.box-dark-theme .summary-card h1,
        body.box-dark-theme .summary-card h2,
        body.box-dark-theme .summary-card h3,
        body.box-dark-theme .summary-card h4,
        body.box-dark-theme .summary-card h5,
        body.box-dark-theme .summary-card h6,
        body.box-dark-theme .feature-card h1,
        body.box-dark-theme .feature-card h2,
        body.box-dark-theme .feature-card h3,
        body.box-dark-theme .feature-card h4,
        body.box-dark-theme .feature-card h5,
        body.box-dark-theme .feature-card h6 {
            color: #FFF9F1 !important;
        }

        body.box-dark-theme .card .text-muted,
        body.box-dark-theme .summary-card .text-muted,
        body.box-dark-theme .feature-card .text-muted {
            color: rgba(255, 249, 241, 0.72) !important;
        }

        body.box-dark-theme .card .form-control,
        body.box-dark-theme .card .form-select,
        body.box-dark-theme .card .input-group-text {
            background-color: #0D1C16 !important;
            border-color: rgba(255, 249, 241, 0.08) !important;
            color: #FFF9F1 !important;
        }

        body.box-dark-theme .card .form-control::placeholder {
            color: rgba(255, 249, 241, 0.48);
        }

        /* Preserve clear dark text on the light FAQ accordion controls. */
        body.box-dark-theme .card .accordion-button {
            background-color: #F8F9FA !important;
            color: #2F1F17 !important;
        }

        body.box-dark-theme .card .accordion-button::after {
            filter: none;
        }

        /* Tactile press feedback for interactive cards and controls on every public page. */
        .card,
        .summary-card,
        .feature-card,
        .step-card,
        .feature-box,
        .btn {
            transition: transform var(--transition-fast), box-shadow var(--transition-fast), filter var(--transition-fast);
        }

        .card:active,
        .summary-card:active,
        .feature-card:active,
        .step-card:active,
        .feature-box:active,
        .btn:active {
            transform: translateY(2px) scale(0.99) !important;
            box-shadow: 0 7px 16px rgba(19, 37, 30, 0.28) !important;
            filter: brightness(0.98);
        }

        /* 3D hover and moving spotlight, based on the reference design. */
        body.non-home-page .card,
        body.non-home-page .summary-card,
        body.non-home-page .feature-card,
        body.non-home-page .step-card,
        body.non-home-page .feature-box {
            position: relative;
            isolation: isolate;
            transform-style: preserve-3d;
        }

        body.non-home-page .card::after,
        body.non-home-page .summary-card::after,
        body.non-home-page .feature-card::after,
        body.non-home-page .step-card::after,
        body.non-home-page .feature-box::after {
            content: '';
            position: absolute;
            z-index: -1;
            width: 11rem;
            height: 11rem;
            top: 50%;
            left: 50%;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.72) 0%, rgba(185, 122, 87, 0.20) 34%, transparent 70%);
            transform: translate(-50%, -50%) scale(0.65);
            opacity: 0;
            transition: opacity var(--transition-smooth), transform 500ms ease;
            pointer-events: none;
        }

        @media (hover: hover) {
            body.non-home-page .card:hover,
            body.non-home-page .summary-card:hover,
            body.non-home-page .feature-card:hover,
            body.non-home-page .step-card:hover,
            body.non-home-page .feature-box:hover {
                transform: perspective(900px) translateY(-9px) rotateX(2deg) rotateY(-1.5deg);
                box-shadow: 0 26px 46px rgba(19, 37, 30, 0.25) !important;
            }

            body.non-home-page .card:hover::after,
            body.non-home-page .summary-card:hover::after,
            body.non-home-page .feature-card:hover::after,
            body.non-home-page .step-card:hover::after,
            body.non-home-page .feature-box:hover::after {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1.35);
                animation: cardSpotlight 2.8s ease-in-out infinite alternate;
            }
        }

        @keyframes cardSpotlight {
            from { margin-left: -18%; margin-top: -12%; }
            to { margin-left: 18%; margin-top: 12%; }
        }

        @media (prefers-reduced-motion: reduce) {
            body.non-home-page { animation: none; }
            .page-orbit-lines span { animation: none; }
            body.non-home-page .card:hover,
            body.non-home-page .summary-card:hover,
            body.non-home-page .feature-card:hover,
            body.non-home-page .step-card:hover,
            body.non-home-page .feature-box:hover { transform: translateY(-4px); }
            body.non-home-page .card:hover::after,
            body.non-home-page .summary-card:hover::after,
            body.non-home-page .feature-card:hover::after,
            body.non-home-page .step-card:hover::after,
            body.non-home-page .feature-box:hover::after { animation: none; }
        }

        a {
            text-decoration: none !important;
        }

        img {
            max-width: 100%;
            height: auto;
            display: block;
        }

        .navbar-custom {
            /* Use the homepage's dark, cinematic navigation surface site-wide. */
            background: rgba(23, 35, 30, 0.82) !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(255, 249, 241, 0.12) !important;
            transition: all var(--transition-fast);
            padding: 1rem 0;
        }

        .navbar-custom.scrolled {
            transform: translateY(0);
            background: rgba(23, 35, 30, 0.96) !important;
            box-shadow: 0 18px 45px rgba(0, 0, 0, 0.16);
            padding: 0.75rem 0;
        }

        .navbar-custom .navbar-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.85rem;
            font-size: 1.05rem;
            color: #FFF9F1;
        }

        .navbar-custom .brand-copy {
            line-height: 1.05;
        }

        .navbar-custom .brand-copy .brand-title {
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .navbar-custom .brand-copy .brand-tagline {
            display: block;
            font-size: 0.82rem;
            color: rgba(255, 249, 241, 0.64);
            font-weight: 500;
        }

        .navbar-nav .nav-link {
            color: #FFF9F1;
            font-weight: 500;
            padding: 0.5rem 0.55rem;
            position: relative;
            transition: color var(--transition-smooth), transform var(--transition-fast);
        }

        .navbar-nav .nav-link:hover,
        .navbar-nav .nav-link.active {
            color: #F6C18F;
        }

        .navbar-nav .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--color-green);
            transition: width var(--transition-smooth), left var(--transition-smooth);
            transform: translateX(-50%);
        }

        .navbar-nav .nav-link:hover::after,
        .navbar-nav .nav-link.active::after {
            width: 65%;
            left: 50%;
        }

        .navbar-custom .btn {
            border-radius: 999px;
            padding: 0.7rem 1.5rem;
            font-weight: 600;
        }

        .btn-brand-success {
            background-color: var(--color-green);
            color: var(--color-white);
            border: 1px solid var(--color-green);
            box-shadow: 0 14px 30px rgba(185, 122, 87, 0.18);
            transition: transform var(--transition-fast), filter var(--transition-fast), box-shadow var(--transition-fast);
        }

        .btn-brand-success:hover,
        .btn-brand-success:focus {
            background-color: #1f8a3b;
            border-color: #1f8a3b;
            transform: translateY(-1px);
            filter: brightness(1.02);
            box-shadow: 0 18px 35px rgba(185, 122, 87, 0.25);
        }

        .btn-outline-navy {
            color: #FFF9F1;
            background: transparent;
            border: 1.5px solid rgba(255, 249, 241, 0.38);
            transition: all var(--transition-fast);
        }

        .btn-outline-navy:hover,
        .btn-outline-navy:focus {
            color: #17231E;
            background-color: #FFF9F1;
            border-color: #FFF9F1;
            transform: translateY(-1px);
        }

        .navbar-toggler {
            border: 1px solid rgba(255, 249, 241, 0.4);
        }

        .navbar-toggler-icon {
            filter: invert(1);
        }

        @media (max-width: 991px) {
            .navbar-custom {
                padding: 0.85rem 0;
            }
            .navbar-nav {
                margin-top: 0.6rem;
            }
            .nav-buttons {
                width: 100%;
                justify-content: flex-start;
            }
        }

        .page-body {
            min-height: 100vh;
            padding-top: 96px;
            background-color: var(--color-bg);
        }

        /* Footer specific style preserved in header for reuse */
        .footer-section {
            background: linear-gradient(180deg, rgba(78, 54, 41, 0.98) 0%, rgba(185, 122, 87, 0.92) 45%, rgba(17, 24, 39, 0.95) 100%);
            color: #FAF6EE;
            border-top-left-radius: 2rem;
            border-top-right-radius: 2rem;
            overflow: hidden;
        }

        .footer-section a {
            color: #FAF6EE;
        }

        .footer-section a:hover {
            color: #D1FAE5;
            text-decoration: none;
        }

        .footer-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1.35rem;
            padding: 1.8rem;
            min-height: 100%;
            transition: transform var(--transition-fast), background var(--transition-fast);
        }

        .footer-card:hover {
            transform: translateY(-4px);
            background: rgba(255, 255, 255, 0.12);
        }

        .footer-title {
            margin-bottom: 1.4rem;
            color: var(--color-white);
            font-size: 1.15rem;
            font-weight: 700;
        }

        .footer-text {
            color: rgba(248, 250, 252, 0.82);
            line-height: 1.85;
        }

        .footer-list {
            padding-left: 0;
            list-style: none;
            margin: 0;
        }

        .footer-list li {
            margin-bottom: 0.9rem;
        }

        .footer-list li a {
            color: rgba(248, 250, 252, 0.85);
            font-size: 0.95rem;
        }

        .footer-list li a:hover {
            color: #E2E8F0;
        }

        .footer-social a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            margin-right: 0.75rem;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.08);
            transition: transform var(--transition-fast), background var(--transition-fast);
        }

        .footer-social a:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.14);
        }

        .newsletter-form {
            display: grid;
            gap: 0.85rem;
        }

        .newsletter-form input[type="email"] {
            width: 100%;
            padding: 0.95rem 1rem;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.08);
            color: #FAF6EE;
        }

        .newsletter-form input[type="email"]::placeholder {
            color: rgba(248, 250, 252, 0.7);
        }

        .newsletter-form input[type="email"]:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.4);
            box-shadow: 0 0 0 4px rgba(185, 122, 87, 0.12);
            background: rgba(255, 255, 255, 0.12);
        }

        .newsletter-form button {
            border-radius: 999px;
            padding: 0.95rem 1.4rem;
            background: var(--color-orange);
            border: 1px solid var(--color-orange);
            color: var(--color-white);
            transition: transform var(--transition-fast), background var(--transition-fast);
        }

        .newsletter-form button:hover,
        .newsletter-form button:focus {
            background: #de6b0d;
            border-color: #de6b0d;
            transform: translateY(-1px);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            padding-top: 1.5rem;
            margin-top: 1.8rem;
        }

        .footer-bottom p {
            margin: 0;
            color: rgba(248, 250, 252, 0.72);
            font-size: 0.95rem;
        }

        @media (max-width: 767px) {
            .page-body {
                padding-top: 110px;
            }
            .footer-card {
                padding: 1.5rem;
            }
        }
    </style>
    <style>
        <?php echo $pageStyles ?? ''; ?>
    </style>
</head>
<body class="page-body <?php echo $isHomePage ? 'home-page' : 'non-home-page'; ?><?php echo $useDarkBoxTheme ? ' box-dark-theme' : ''; ?>">
<?php if (!$isHomePage): ?>
    <div class="page-orbit-lines" aria-hidden="true"><span></span><span></span><span></span></div>
<?php endif; ?>

<header class="header-offset">
    <nav class="navbar navbar-expand-lg navbar-custom fixed-top">
        <div class="container px-3 px-lg-4">
            <a class="navbar-brand" href="<?php echo $rootUrl; ?>/index.php" aria-label="ImpactOne homepage">
                <img src="<?php echo $rootUrl; ?>/assets/images/logo.png" alt="ImpactOne logo" width="40" height="40">
                <div class="brand-copy">
                    <span class="brand-title">ImpactOne</span>
                    <span class="brand-tagline">One Platform. Infinite Impact.</span>
                </div>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#impactoneNavbar" aria-controls="impactoneNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="impactoneNavbar">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                    <?php foreach ($menuItems as $item): ?>
                        <?php $isActive = ($currentFile === $item['file']); ?>
                        <li class="nav-item">
                            <a class="nav-link<?php echo $isActive ? ' active' : ''; ?>" href="<?php echo $item['href']; ?>"<?php echo $isActive ? ' aria-current="page"' : ''; ?> role="menuitem">
                                <?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex gap-2 mt-3 mt-lg-0">
                    <a class="btn btn-sm btn-outline-navy" href="<?php echo $rootUrl; ?>/login.php">Login</a>
                    <a class="btn btn-sm btn-brand-success" href="<?php echo $rootUrl; ?>/register.php">Register</a>
                </div>
            </div>
        </div>
    </nav>
</header>
<div class="impact-marquee" aria-label="ImpactOne community highlights">
    <div class="impact-marquee__track">
        <span>Verified NGOs <i class="bi bi-heart-fill"></i></span>
        <span>Real Community Impact <i class="bi bi-stars"></i></span>
        <span>Volunteer With Purpose <i class="bi bi-people-fill"></i></span>
        <span>Transparent Giving <i class="bi bi-shield-check"></i></span>
        <span aria-hidden="true">Verified NGOs <i class="bi bi-heart-fill"></i></span>
        <span aria-hidden="true">Real Community Impact <i class="bi bi-stars"></i></span>
        <span aria-hidden="true">Volunteer With Purpose <i class="bi bi-people-fill"></i></span>
        <span aria-hidden="true">Transparent Giving <i class="bi bi-shield-check"></i></span>
    </div>
</div>
