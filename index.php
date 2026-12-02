<?php
/**
 * ImpactOne - Community Service Exchange Website
 * Homepage (index.php)
 * 
 * Connecting NGOs, Volunteers, and Donors on one platform.
 * Tagline: One Platform. Infinite Impact.
 * 
 * Version: 1.0.0
 */

// Load core configuration and database setup
require_once __DIR__ . '/config/app.php';

$brand_name = "ImpactOne";
$tagline = "One Platform. Infinite Impact.";

// Image Asset Configurations (Easy to modify / swap with database paths)
$images = [
    'logo' => 'assets/images/logo.png',
    'hero_illustration' => 'assets/images/teamwork-for-a-greener-world.png',
    
    // High-quality, context-relevant Unsplash images for cards
    'event_tree' => 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=600&q=80',
    'event_food' => 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=600&q=80',
    'event_blood' => 'https://images.unsplash.com/photo-1615461066841-4f104785c3b7?auto=format&fit=crop&w=600&q=80',
    
    'campaign_food' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=600&q=80',
    'campaign_education' => 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=600&q=80',
    'campaign_medical' => 'https://images.unsplash.com/photo-1584515979956-d9f6e5d09982?auto=format&fit=crop&w=600&q=80',
];

// Query Dynamic Stats Counters from DB
$db_ngos_count = 0;
$db_vols_count = 0;
try {
    $db_ngos_count = $pdo->query("SELECT COUNT(*) FROM ngos WHERE verification_status = 'verified'")->fetchColumn();
    $db_vols_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'volunteer'")->fetchColumn();
} catch (Exception $e) {}

$stats = [
    ['count' => 250 + $db_ngos_count, 'suffix' => '+', 'label' => 'Verified NGOs', 'icon' => 'bi-building-check', 'color' => '#4E3629'],
    ['count' => 15000 + $db_vols_count, 'suffix' => '+', 'label' => 'Volunteers Joined', 'icon' => 'bi-people-fill', 'color' => '#B97A57'],
    ['count' => 850, 'suffix' => '+', 'label' => 'Events Completed', 'icon' => 'bi-calendar2-check-fill', 'color' => '#BC5434'],
    ['count' => 25, 'prefix' => '₹', 'suffix' => 'L+', 'label' => 'Donations Raised', 'icon' => 'bi-currency-rupee', 'color' => '#B97A57'],
    ['count' => 50000, 'suffix' => '+', 'format' => 'comma', 'label' => 'People Helped', 'icon' => 'bi-emoji-smile-fill', 'color' => '#4E3629']
];

// Events Data (Fallbacks to mock data if database is empty)
$events = [
    [
        'title' => 'Tree Plantation Drive',
        'date' => 'July 15, 2026',
        'location' => 'Sector 62 Park, Noida',
        'vols_needed' => 50,
        'vols_joined' => 32,
        'category' => 'Environment',
        'image' => $images['event_tree'],
        'desc' => 'Join us in planting 1,000 saplings to improve our urban green cover and combat rising summer temperatures.'
    ],
    [
        'title' => 'Food Distribution Camp',
        'date' => 'July 20, 2026',
        'location' => 'Dharavi Slums, Mumbai',
        'vols_needed' => 30,
        'vols_joined' => 28,
        'category' => 'Community',
        'image' => $images['event_food'],
        'desc' => 'Help package and distribute freshly cooked hot meals and weekly grocery kits to 500+ daily wage earners.'
    ],
    [
        'title' => 'Blood Donation Camp',
        'date' => 'July 28, 2026',
        'location' => 'Red Cross Center, Bangalore',
        'vols_needed' => 20,
        'vols_joined' => 15,
        'category' => 'Healthcare',
        'image' => $images['event_blood'],
        'desc' => 'Partnering with City Blood Bank to save lives. Volunteers needed for donor support, registration, and logistics.'
    ]
];

$db_events = [];
try {
    $stmt = $pdo->query("SELECT * FROM events WHERE status = 'approved' ORDER BY event_date ASC LIMIT 3");
    while ($row = $stmt->fetch()) {
        $db_events[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'date' => date('F d, Y', strtotime($row['event_date'])),
            'location' => $row['location'],
            'vols_needed' => $row['vols_needed'],
            'vols_joined' => $row['vols_joined'],
            'category' => $row['category'],
            'image' => $row['image'] ?? $images['event_tree'],
            'desc' => $row['description']
        ];
    }
} catch (Exception $e) {}

if (count($db_events) > 0) {
    $events = $db_events;
}

// Campaigns Data (Fallbacks to mock data if database is empty)
$campaigns = [
    [
        'title' => 'Food for Needy People',
        'raised' => 420000,
        'goal' => 600000,
        'category' => 'Hunger Relief',
        'image' => $images['campaign_food'],
        'desc' => 'Provide essential monthly grocery kits containing rice, lentils, oil, and flour to families facing severe food insecurity.'
    ],
    [
        'title' => 'Education for Children',
        'raised' => 850000,
        'goal' => 1000000,
        'category' => 'Education',
        'image' => $images['campaign_education'],
        'desc' => 'Sponsor tuition, uniforms, textbooks, and tablets for 100 underprivileged children in rural learning centers.'
    ],
    [
        'title' => 'Medical Help Campaign',
        'raised' => 1230000,
        'goal' => 1500000,
        'category' => 'Healthcare',
        'image' => $images['campaign_medical'],
        'desc' => 'Support emergency cardiac surgeries and essential cancer treatments for patients from low-income backgrounds.'
    ]
];

$db_campaigns = [];
try {
    $stmt = $pdo->query("SELECT * FROM campaigns WHERE status = 'active' ORDER BY id DESC LIMIT 3");
    while ($row = $stmt->fetch()) {
        $db_campaigns[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'raised' => $row['raised_amount'],
            'goal' => $row['goal_amount'],
            'category' => $row['category'],
            'image' => $row['image'] ?? $images['campaign_food'],
            'desc' => $row['description']
        ];
    }
} catch (Exception $e) {}

if (count($db_campaigns) > 0) {
    $campaigns = $db_campaigns;
}

// How It Works Steps Array
$steps = [
    [
        'num' => '01',
        'title' => 'NGOs Post Needs',
        'desc' => 'Verified non-profits set up events and donation campaigns with clear requirements and specific goals.',
        'icon' => 'bi-file-earmark-plus'
    ],
    [
        'num' => '02',
        'title' => 'Volunteers Join & Serve',
        'desc' => 'Interested individuals find events, join causes, participate on-field, and earn verified impact points.',
        'icon' => 'bi-person-check'
    ],
    [
        'num' => '03',
        'title' => 'Donors Support Causes',
        'desc' => 'Sponsors contribute money or critical physical resources, and trace exactly how their contribution is utilized.',
        'icon' => 'bi-gift'
    ]
];

// Features Grid Array
$features = [
    [
        'title' => 'AI Volunteer Matching',
        'desc' => 'Our smart matching algorithm recommends activities based on your skills, geographic location, and active interests.',
        'icon' => 'bi-cpu-fill',
        'bg_color' => 'rgba(78, 54, 41, 0.06)',
        'icon_color' => '#4E3629'
    ],
    [
        'title' => 'Attendance Verification',
        'desc' => 'Easy check-in verification managed directly by host NGOs to secure your community service credits.',
        'icon' => 'bi-calendar-check-fill',
        'bg_color' => 'rgba(185, 122, 87, 0.06)',
        'icon_color' => '#B97A57'
    ],
    [
        'title' => 'Certificate Verification',
        'desc' => 'Instantly download and share block-chained verified participation certificates to add to your CV or social profiles.',
        'icon' => 'bi-patch-check-fill',
        'bg_color' => 'rgba(188, 84, 52, 0.06)',
        'icon_color' => '#BC5434'
    ],
    [
        'title' => 'Impact Dashboard',
        'desc' => 'Interactive graphs tracking your volunteer hours, campaigns supported, and carbon footprint reduction points.',
        'icon' => 'bi-speedometer2',
        'bg_color' => 'rgba(78, 54, 41, 0.06)',
        'icon_color' => '#4E3629'
    ],
    [
        'title' => 'Leaderboard & Badges',
        'desc' => 'Stay motivated! Earn rank, levels, and badges like "Eco Warrior" or "Health Hero" as you serve the community.',
        'icon' => 'bi-trophy-fill',
        'bg_color' => 'rgba(185, 122, 87, 0.06)',
        'icon_color' => '#B97A57'
    ],
    [
        'title' => 'Donation Tracking',
        'desc' => 'Trace every rupee you donate. Get detailed reports and photos directly showing how your funds were utilized.',
        'icon' => 'bi-graph-up-arrow',
        'bg_color' => 'rgba(188, 84, 52, 0.06)',
        'icon_color' => '#BC5434'
    ]
];

$pageTitle = "ImpactOne | One Platform. Infinite Impact.";
$pageStyles = <<<'CSS'
        @import url('https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap');

        :root {
            /* Branding Colors */
            --color-navy: #4E3629;
            --color-navy-dark: #FFFFFF;
            --color-green: #B97A57;
            --color-orange: #BC5434;
            --color-bg-light: #FAF6EE;
            --color-white: #FFFFFF;
            --color-text-dark: #2F1F17;
            --color-text-gray: #70635C;
            
            /* Font Stacks */
            --font-body: 'Inter', sans-serif;
            --font-heading: 'Outfit', sans-serif;
            
            /* Custom Transition speed */
            --transition-speed: 0.3s;
        }

        body {
            font-family: var(--font-body);
            color: var(--color-text-dark);
            background-color: var(--color-bg-light);
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: var(--font-heading);
            color: var(--color-navy);
            font-weight: 700;
        }

        /* Helper Typography Classes */
        .text-brand-navy { color: var(--color-navy) !important; }
        .text-brand-green { color: var(--color-green) !important; }
        .text-brand-orange { color: var(--color-orange) !important; }
        .text-brand-gray { color: var(--color-text-gray) !important; }
        .bg-brand-light { background-color: var(--color-bg-light) !important; }
        .bg-brand-navy { background-color: var(--color-navy) !important; }
        .bg-light-green { background-color: rgba(185, 122, 87, 0.1) !important; }
        .bg-light-orange { background-color: rgba(188, 84, 52, 0.1) !important; }

        /* Utility Transitions */
        .transition-all {
            transition: all var(--transition-speed) ease-in-out;
        }

        /* Custom Button System */
        .btn-brand-success {
            display: inline-block;
            background-color: var(--color-green);
            color: var(--color-white);
            border: 1px solid var(--color-green);
            transition: all var(--transition-speed) ease;
        }
        .btn-brand-success:hover, .btn-brand-success:focus {
            background-color: #1a8337;
            border-color: #1a8337;
            color: var(--color-white);
            transform: translateY(-2px);
        }

        .btn-brand-orange {
            display: inline-block;
            background-color: var(--color-orange);
            color: var(--color-white);
            border: 1px solid var(--color-orange);
            transition: all var(--transition-speed) ease;
        }
        .btn-brand-orange:hover, .btn-brand-orange:focus {
            background-color: #e05e0c;
            border-color: #e05e0c;
            color: var(--color-white);
            transform: translateY(-2px);
        }

        .btn-brand-outline-navy {
            display: inline-block;
            background-color: transparent;
            color: var(--color-navy);
            border: 2px solid var(--color-navy);
            transition: all var(--transition-speed) ease;
        }
        .btn-brand-outline-navy:hover, .btn-brand-outline-navy:focus {
            background-color: var(--color-navy);
            color: var(--color-white);
            transform: translateY(-2px);
        }

        .btn-brand-navy {
            display: inline-block;
            background-color: var(--color-navy);
            color: var(--color-white);
            border: 1px solid var(--color-navy);
            transition: all var(--transition-speed) ease;
        }
        .btn-brand-navy:hover, .btn-brand-navy:focus {
            background-color: var(--color-navy-dark);
            border-color: var(--color-navy-dark);
            color: var(--color-white);
            transform: translateY(-2px);
        }

        /* Glassmorphism Header */
        .navbar-custom {
            background-color: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
            transition: all var(--transition-speed) ease;
        }
        .navbar-custom.scrolled {
            box-shadow: 0 10px 15px -3px rgba(78, 54, 41, 0.05);
            padding-top: 0.6rem !important;
            padding-bottom: 0.6rem !important;
        }
        .navbar-toggler:focus {
            box-shadow: none;
        }
        .nav-link {
            transition: color var(--transition-speed) ease;
            position: relative;
        }
        .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 50%;
            background-color: var(--color-green);
            transition: all var(--transition-speed) ease;
            transform: translateX(-50%);
        }
        .nav-link:hover::after, .nav-link.active::after {
            width: 80%;
        }

        /* Homepage hero */
        .hero-section {
            position: relative;
            min-height: 100vh;
            isolation: isolate;
            color: #FFF9F1;
            background:
                radial-gradient(circle at 88% 18%, rgba(188, 84, 52, 0.52), transparent 28%),
                radial-gradient(circle at 60% 88%, rgba(185, 122, 87, 0.22), transparent 35%),
                #17231E;
            padding-top: calc(8rem - 75px) !important;
            padding-bottom: 10rem !important;
        }
        .ngo-3d-scene {
            position: absolute;
            top: 300px;
            right: 0;
            bottom: 0;
            left: 0;
            width: 100%;
            height: calc(100% - 300px);
            z-index: 0;
            pointer-events: none;
            perspective: 1000px;
            overflow: hidden;
            background: radial-gradient(circle at 50% 72%, rgba(185, 122, 87, 0.31), transparent 38%), radial-gradient(circle at 18% 16%, rgba(188, 84, 52, 0.2), transparent 26%);
        }
        .impact-globe { position: absolute; width: min(42vw, 520px); aspect-ratio: 1; left: 50%; top: 50%; transform: translate(-50%, -42%) rotateX(62deg) rotateZ(-18deg); border-radius: 50%; border: 1px solid rgba(255, 249, 241, 0.22); background: repeating-radial-gradient(ellipse at center, transparent 0 12%, rgba(255, 249, 241, 0.16) 12.4% 12.9%, transparent 13.3% 22%), repeating-linear-gradient(90deg, transparent 0 12%, rgba(188, 84, 52, 0.22) 12.4% 12.8%, transparent 13.2% 25%), radial-gradient(circle at 40% 35%, rgba(255,249,241,0.35), rgba(185,122,87,0.24) 46%, rgba(12,24,19,0.26) 70%); box-shadow: 0 38px 70px rgba(0, 0, 0, 0.35), inset -18px -20px 30px rgba(0, 0, 0, 0.22); animation: impactGlobeTurn 18s linear infinite; }
        .impact-orbit { position: absolute; left: 50%; top: 50%; width: min(58vw, 710px); height: min(18vw, 220px); border: 1px solid rgba(188, 84, 52, 0.24); border-radius: 50%; transform: translate(-50%, -50%) rotateX(68deg) rotateZ(-16deg); animation: impactOrbitTurn 14s linear infinite; }
        .impact-orbit::before, .impact-orbit::after { content: ''; position: absolute; width: 12px; height: 12px; border-radius: 50%; background: #BC5434; box-shadow: 0 0 0 7px rgba(188, 84, 52, 0.12), 0 0 18px rgba(188, 84, 52, 0.55); }
        .impact-orbit::before { top: -6px; left: 18%; }
        .impact-orbit::after { bottom: -6px; right: 16%; background: #B97A57; box-shadow: 0 0 0 7px rgba(185, 122, 87, 0.13), 0 0 18px rgba(185, 122, 87, 0.55); }
        .impact-token { position: absolute; display: grid; place-items: center; width: 58px; height: 58px; border-radius: 18px; color: #4E3629; background: rgba(255, 249, 241, 0.13); border: 1px solid rgba(255,255,255,0.26); box-shadow: 0 18px 36px rgba(0, 0, 0, 0.26); backdrop-filter: blur(8px); transform-style: preserve-3d; animation: impactTokenFloat 5s ease-in-out infinite; }
        .impact-token i { font-size: 1.45rem; transform: translateZ(22px); }
        .impact-token--heart { left: 22%; top: 26%; color: #BC5434; animation-delay: -1s; }
        .impact-token--people { right: 20%; top: 33%; color: #B97A57; animation-delay: -2.5s; }
        .impact-token--shield { left: 33%; bottom: 13%; color: #4E3629; animation-delay: -3.5s; }
        @keyframes impactGlobeTurn { from { transform: translate(-50%, -42%) rotateX(62deg) rotateZ(-18deg) rotateY(0deg); } to { transform: translate(-50%, -42%) rotateX(62deg) rotateZ(-18deg) rotateY(360deg); } }
        @keyframes impactOrbitTurn { from { transform: translate(-50%, -50%) rotateX(68deg) rotateZ(-16deg) rotateY(0deg); } to { transform: translate(-50%, -50%) rotateX(68deg) rotateZ(-16deg) rotateY(360deg); } }
        @keyframes impactTokenFloat { 0%, 100% { transform: translate3d(0, 0, 0) rotateX(0deg) rotateY(0deg); } 50% { transform: translate3d(0, -16px, 32px) rotateX(8deg) rotateY(-10deg); } }
        }
        .hero-bg-overlay {
            position: absolute;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background: linear-gradient(to bottom, #17231E 0%, rgba(23,35,30,0.78) 27%, rgba(23,35,30,0.2) 58%, #17231E 100%);
        }
        .hero-section .container {
            z-index: 2;
        }
        .hero-section .text-brand-navy,
        .hero-section h1 { color: #FFF9F1 !important; }
        .hero-section .text-brand-gray { color: rgba(255, 249, 241, 0.74) !important; }
        .hero-section .text-brand-green { color: #F0AE6D !important; }
        .hero-section .bg-brand-light { background-color: rgba(255, 249, 241, 0.1) !important; }
        .hero-section .hero-card-wrapper { background: rgba(255, 249, 241, 0.09) !important; border-color: rgba(255, 249, 241, 0.19) !important; box-shadow: 0 24px 54px rgba(0, 0, 0, 0.32) !important; backdrop-filter: blur(16px); }
        .hero-section .floating-badge { background: rgba(23, 35, 30, 0.92) !important; border-color: rgba(246, 193, 143, 0.32) !important; box-shadow: 0 16px 30px rgba(0, 0, 0, 0.28) !important; }
        .hero-section .floating-badge .text-brand-navy, .hero-section .floating-badge .fw-bold { color: #FFF9F1 !important; }
        .hero-section .floating-badge .text-muted { color: rgba(255, 249, 241, 0.62) !important; }
        .hero-section .floating-badge .bg-light-green, .hero-section .floating-badge .bg-light-orange { background: rgba(246, 193, 143, 0.16) !important; }
        .hero-section .floating-badge .text-brand-green, .hero-section .floating-badge .text-brand-orange { color: #F6C18F !important; }
        .hero-section .btn-brand-success,
        .hero-section .btn-brand-orange {
            background-color: #BC5434;
            border-color: #BC5434;
        }
        .hero-section .btn-brand-outline-navy {
            color: #FFF9F1;
            background: rgba(255, 249, 241, 0.08) !important;
            border-color: rgba(255, 249, 241, 0.38);
        }
        .hero-text-in {
            opacity: 0;
            transform: translateX(-52px);
            animation: heroTextSlideRight 0.78s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .hero-text-delay-1 { animation-delay: 0.08s; }
        .hero-text-delay-2 { animation-delay: 0.22s; }
        .hero-text-delay-3 { animation-delay: 0.36s; }
        .hero-buttons-in {
            opacity: 0;
            transform: translateY(36px);
            animation: heroButtonsRise 0.72s cubic-bezier(0.22, 1, 0.36, 1) 0.54s forwards;
        }
        @keyframes heroTextSlideRight {
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes heroButtonsRise {
            to { opacity: 1; transform: translateY(0); }
        }

        /* Alternating dark NGO sections inspired by the reference's contrast rhythm. */
        .impact-dark-section {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 86% 8%, rgba(188, 84, 52, 0.26), transparent 25%),
                radial-gradient(circle at 8% 92%, rgba(185, 122, 87, 0.17), transparent 29%),
                #17231E !important;
        }
        .impact-dark-section::before {
            content: '';
            position: absolute;
            width: 520px;
            height: 520px;
            right: -250px;
            top: 15%;
            border: 1px solid rgba(255,249,241,0.12);
            border-radius: 48% 52% 43% 57%;
            transform: rotate(24deg);
            animation: organicDrift 12s ease-in-out infinite;
        }
        .impact-dark-section .container { position: relative; z-index: 1; }
        .impact-dark-section > .container h2,
        .impact-dark-section > .container .text-brand-navy { color: #FFF9F1 !important; }
        .impact-dark-section > .container .text-brand-gray { color: rgba(255,249,241,0.72) !important; }
        .impact-dark-section .badge { background: rgba(255,249,241,0.1) !important; color: #F6C18F !important; border-color: rgba(255,249,241,0.18) !important; }
        .impact-dark-section .feature-box {
            background: rgba(255,249,241,0.08) !important;
            border-color: rgba(255,249,241,0.14) !important;
            box-shadow: none !important;
        }
        .impact-dark-section .feature-box:hover { background: rgba(255,249,241,0.14) !important; }
        .impact-dark-section .feature-box .text-brand-navy { color: #FFF9F1 !important; }
        .impact-dark-section .feature-box .text-brand-gray { color: rgba(255,249,241,0.7) !important; }
        .home-3d-decor {
            position: absolute;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }
        .home-3d-decor > * { position: absolute; display: grid; place-items: center; }
        .home-3d-heart {
            width: 56px;
            height: 56px;
            border: 1px solid rgba(255,249,241,.34);
            border-radius: 50%;
            color: #fff9f1;
            background: linear-gradient(145deg, #ee987e, #b64a36 58%, #7c2f24);
            box-shadow: inset 7px 7px 11px rgba(255,255,255,.22), inset -8px -8px 12px rgba(82,26,18,.28), 0 15px 22px rgba(0,0,0,.24);
            animation: homeHeartFloat 4.8s ease-in-out infinite;
        }
        .home-3d-heart i { font-size: 1.75rem; filter: drop-shadow(0 4px 3px rgba(0,0,0,.22)); }
        .home-3d-sparkle { color: #f8d990; filter: drop-shadow(0 7px 6px rgba(0,0,0,.24)); animation: homeSparklePulse 3.4s ease-in-out infinite; }
        .home-3d-sparkle i { font-size: 2rem; }
        .home-3d-sparkle--small i { font-size: 1.2rem; }
        .home-3d-orb {
            width: 72px;
            height: 72px;
            border: 1px solid rgba(255,249,241,.3);
            border-radius: 34% 66% 54% 46%;
            color: #fff9f1;
            background: linear-gradient(145deg, rgba(117,163,121,.95), rgba(35,72,53,.95));
            box-shadow: inset 8px 8px 13px rgba(255,255,255,.18), inset -9px -9px 14px rgba(7,27,18,.28), 0 17px 24px rgba(0,0,0,.22);
            transform: rotate(-12deg);
            animation: homeOrbFloat 5.8s ease-in-out infinite;
        }
        .home-3d-orb i { font-size: 2rem; filter: drop-shadow(0 5px 3px rgba(0,0,0,.22)); }
        .home-decor-events .home-3d-heart { top: 3.3rem; left: clamp(2rem, 9vw, 10rem); }
        .home-decor-events .home-3d-sparkle:first-child { top: 6rem; right: clamp(3rem, 11vw, 12rem); }
        .home-decor-events .home-3d-sparkle--small { bottom: 5rem; left: clamp(4rem, 15vw, 17rem); animation-delay: 1.1s; }
        .home-decor-events .home-3d-orb { right: clamp(2rem, 7vw, 8rem); bottom: 3rem; animation-delay: .7s; }
        .home-decor-campaigns .home-3d-heart { top: 2.8rem; right: clamp(4rem, 13vw, 15rem); animation-delay: .45s; }
        .home-decor-campaigns .home-3d-sparkle:first-child { top: 5rem; left: clamp(3rem, 10vw, 11rem); animation-delay: 1s; }
        .home-decor-campaigns .home-3d-sparkle--small { right: clamp(2rem, 7vw, 8rem); bottom: 6rem; animation-delay: 1.8s; }
        .home-decor-campaigns .home-3d-orb { left: clamp(2rem, 7vw, 8rem); bottom: 3rem; animation-delay: 1.3s; }
        .home-decor-features .home-3d-heart { top: 3rem; left: clamp(3rem, 12vw, 14rem); animation-delay: .8s; }
        .home-decor-features .home-3d-sparkle:first-child { top: 4.2rem; right: clamp(4rem, 13vw, 15rem); animation-delay: .35s; }
        .home-decor-features .home-3d-sparkle--small { left: clamp(2rem, 7vw, 8rem); bottom: 4rem; animation-delay: 1.6s; }
        .home-decor-features .home-3d-orb { right: clamp(2rem, 7vw, 8rem); bottom: 2.5rem; animation-delay: .9s; }
        .cta-3d-decor { position: absolute; inset: 0; z-index: 0; pointer-events: none; overflow: hidden; }
        .cta-3d-decor > * { position: absolute; display: grid; place-items: center; }
        .cta-3d-decor .home-3d-heart { left: 9%; bottom: 17%; animation-delay: .3s; }
        .cta-3d-decor .home-3d-sparkle { right: 10%; top: 19%; }
        .cta-3d-decor .home-3d-sparkle--small { right: 19%; bottom: 18%; animation-delay: 1.1s; }
        @keyframes homeHeartFloat { 50% { transform: translateY(-13px) rotate(-8deg) scale(1.1); } }
        @keyframes homeSparklePulse { 50% { transform: translateY(-9px) rotate(20deg) scale(1.25); opacity: .72; } }
        @keyframes homeOrbFloat { 50% { transform: translate(7px, -13px) rotate(7deg); } }
        @media (max-width: 767.98px) { .home-3d-decor, .cta-3d-decor { opacity: .35; } .home-3d-orb, .home-3d-sparkle--small { display: none !important; } }
        @media (prefers-reduced-motion: reduce) { .home-3d-decor *, .cta-3d-decor * { animation: none !important; } }
        /* Keep light event cards readable against the dark section. */
        #events .event-card { background: #FFFDF9 !important; }
        #events .event-card .text-brand-navy,
        #events .event-card .card-title { color: #4E3629 !important; }
        #events .event-card .text-brand-gray,
        #events .event-card .card-text,
        #events .event-card .event-details-list { color: #70635C !important; }
        #events .event-card .event-details-list i { color: #BC5434 !important; }
        #events .event-card .badge { background: #B97A57 !important; color: #FFFFFF !important; border-color: #B97A57 !important; }
        #campaigns .campaign-card { background: #FFFDF9 !important; }
        #campaigns .campaign-card .text-brand-navy,
        #campaigns .campaign-card .card-title { color: #4E3629 !important; }
        #campaigns .campaign-card .text-brand-gray,
        #campaigns .campaign-card .card-text,
        #campaigns .campaign-card .campaign-progress-wrapper { color: #70635C !important; }
        #campaigns .campaign-card .badge { background: #BC5434 !important; color: #FFFFFF !important; border-color: #BC5434 !important; }
        .impact-section-connector {
            position: relative;
            height: 76px;
            overflow: hidden;
            background: #17231E;
        }
        .impact-section-connector::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: min(62vw, 760px);
            height: 1px;
            transform: translate(-50%, -50%);
            background: linear-gradient(90deg, transparent, rgba(246,193,143,0.24) 18%, rgba(246,193,143,0.72) 50%, rgba(246,193,143,0.24) 82%, transparent);
        }
        .impact-section-connector::after {
            content: '';
            position: absolute;
            top: 50%;
            left: calc(50% - min(31vw, 380px));
            width: 8px;
            height: 8px;
            border-radius: 50%;
            transform: translateY(-50%);
            background: #F6C18F;
            box-shadow: 0 0 0 5px rgba(246,193,143,0.12), 0 0 18px rgba(246,193,143,0.85);
            animation: connectorTravel 3.5s ease-in-out infinite;
        }
        @keyframes connectorTravel {
            0%, 100% { transform: translateY(-50%) translateX(0); opacity: 0.45; }
            50% { transform: translateY(-50%) translateX(min(62vw, 760px)); opacity: 1; }
        }
        @keyframes organicDrift {
            0%, 100% { transform: rotate(24deg) translate3d(0, 0, 0); }
            50% { transform: rotate(38deg) translate3d(-26px, 18px, 0); }
        }
        .hero-card-wrapper { position: relative; z-index: 2; transition: transform 0.5s cubic-bezier(0.165, 0.84, 0.44, 1); max-width: 480px; border: 1px solid rgba(226, 232, 240, 0.8) !important; }
        .hero-card-wrapper:hover { transform: translateY(-8px); }
        .hero-image-frame {
            height: 380px;
            overflow: hidden;
            border-radius: 0.9rem;
            background: #101d18;
        }
        .logo-hero {
            display: block;
            width: 100%;
            height: 100%;
            max-height: none;
            object-fit: cover;
            object-position: center;
            padding: 0;
            margin: 0;
            animation: heroArtworkFloat 7s ease-in-out infinite;
        }
        @keyframes heroArtworkFloat {
            0%, 100% { transform: scale(1.16) translateY(0); }
            50% { transform: scale(1.23) translateY(-8px); }
        }
        .decorative-blob { position: absolute; border-radius: 50%; filter: blur(60px); z-index: 1; }
        .blob-1 { width: 250px; height: 250px; background-color: rgba(78, 54, 41, 0.1); top: -20px; right: -20px; }
        .blob-2 { width: 200px; height: 200px; background-color: rgba(185, 122, 87, 0.1); bottom: -30px; left: -20px; }
        .floating-badge { position: absolute; display: inline-flex; align-items: center; z-index: 3; border: 1px solid rgba(241, 245, 249, 1); animation: floatAnimation 4s ease-in-out infinite; }
        .badge-top-left { top: -55px; left: -35px; }
        .badge-bottom-right { bottom: -35px; right: -35px; animation-delay: 2s; }
        .icon-circle { width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
        @keyframes floatAnimation { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        /* Stats Cards */
        .stat-card {
            background-color: var(--color-white);
            border: 1.5px solid rgba(78, 54, 41, 0.3) !important;
            box-shadow: 0 8px 18px -10px rgba(78, 54, 41, 0.16);
            transition: all var(--transition-speed) ease-in-out;
        }
        .stat-card:hover {
            transform: translateY(-6px);
            border-color: #B97A57 !important;
            box-shadow: 0 16px 26px -10px rgba(78, 54, 41, 0.22);
        }

        /* Event and Campaign Cards */
        .event-card, .campaign-card {
            transition: all var(--transition-speed) cubic-bezier(0.165, 0.84, 0.44, 1);
            background-color: var(--color-white);
            border: 1px solid rgba(226, 232, 240, 0.7) !important;
        }
        .event-card:hover, .campaign-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(78, 54, 41, 0.08), 0 10px 10px -5px rgba(78, 54, 41, 0.03) !important;
        }
        .event-img, .campaign-img {
            transition: transform 0.5s ease;
        }
        .event-card:hover .event-img, .campaign-card:hover .campaign-img {
            transform: scale(1.04);
        }

        /* How it Works Step Cards & Line */
        .step-connector-line {
            position: absolute;
            top: 70px;
            left: 15%;
            right: 15%;
            height: 2px;
            background: repeating-linear-gradient(to right, rgba(78, 54, 41, 0.2), rgba(78, 54, 41, 0.2) 8px, transparent 8px, transparent 16px);
            z-index: 0;
        }
        .step-card {
            border: 1.5px solid rgba(78, 54, 41, 0.38) !important;
            box-shadow: 0 12px 28px rgba(78, 54, 41, 0.08) !important;
        }
        .step-card:hover {
            transform: translateY(-6px);
            border-color: #B97A57 !important;
            box-shadow: 0 18px 34px -10px rgba(78, 54, 41, 0.2) !important;
        }

        /* Feature Cards */
        .feature-box {
            border: 1px solid rgba(241, 245, 249, 1) !important;
            transition: all var(--transition-speed) ease-in-out;
        }
        .feature-box:hover {
            transform: scale(1.02);
            border-color: rgba(78, 54, 41, 0.15) !important;
            box-shadow: 0 10px 20px -5px rgba(78, 54, 41, 0.06) !important;
        }

        /* Final CTA Styles */
        .cta-banner {
            position: relative;
            border: none;
            border-radius: 2rem !important;
        }
        .cta-bg-shape {
            position: absolute;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.03);
            z-index: 0;
        }
        .cta-bg-shape.shape-1 {
            width: 320px;
            height: 320px;
            top: -120px;
            left: -100px;
        }
        .cta-bg-shape.shape-2 {
            width: 280px;
            height: 280px;
            bottom: -90px;
            right: -80px;
        }

        /* Footer Custom styles */
        .footer {
            background-color: var(--color-navy-dark) !important;
        }
        .footer-links a {
            transition: all var(--transition-speed) ease;
        }
        .footer-links a:hover {
            color: var(--color-white) !important;
            padding-left: 6px;
        }
        .social-icon-btn {
            width: 38px;
            height: 38px;
            background-color: rgba(255, 255, 255, 0.08);
            color: var(--color-white);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all var(--transition-speed) ease;
        }
        .social-icon-btn:hover {
            background-color: var(--color-orange) !important;
            color: var(--color-white) !important;
            transform: translateY(-3px);
        }
        .footer-contact-info i {
            font-size: 1.15rem;
            flex-shrink: 0;
        }
        .footer-contact-info {
            display: flex;
        }
        .hover-white:hover {
            color: var(--color-white) !important;
        }

        /* Responsiveness Overrides */
        @media (max-width: 991px) {
            .floating-badge { position: static !important; margin-top: 15px; width: 100%; display: inline-flex; justify-content: start !important; }
            .hero-section {
                min-height: auto;
                padding-top: 5rem !important;
                padding-bottom: 6rem !important;
            }
            .ngo-3d-scene { top: 220px; height: calc(100% - 220px); }
            .impact-globe { width: min(82vw, 430px); }
            .impact-orbit { width: 100vw; height: 34vw; }
            .impact-token--heart { left: 8%; }
            .impact-token--people { right: 7%; }
            .hero-card-wrapper { margin: 0 auto; }
            .hero-image-frame { height: 330px; }
            .step-connector-line {
                display: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .impact-globe, .impact-orbit, .impact-token, .logo-hero, .hero-text-in, .hero-buttons-in { animation: none; opacity: 1; transform: none; }
            .impact-dark-section::before { animation: none; }
            .impact-section-connector::after { animation: none; }
        }

CSS;

$pageScripts = '';
?>

<?php include 'includes/header.php'; ?>

    <!-- ==========================================
         HERO SECTION
         ========================================== -->
    <section class="hero-section py-5 d-flex align-items-center position-relative overflow-hidden">
        <div class="ngo-3d-scene" aria-hidden="true">
            <div class="impact-globe"></div><div class="impact-orbit"></div>
            <div class="impact-token impact-token--heart"><i class="bi bi-heart-fill"></i></div>
            <div class="impact-token impact-token--people"><i class="bi bi-people-fill"></i></div>
            <div class="impact-token impact-token--shield"><i class="bi bi-shield-check"></i></div>
        </div>
        <div class="hero-bg-overlay"></div>
        <div class="container position-relative z-1 py-4 py-lg-5">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 text-center text-lg-start">
                    <span class="hero-text-in hero-text-delay-1 badge bg-brand-light text-brand-navy border border-navy-subtle px-3 py-2 rounded-pill fw-semibold mb-3"><i class="bi bi-stars text-brand-orange me-1"></i> One Platform. Infinite Impact.</span>
                    <h1 class="hero-text-in hero-text-delay-2 display-4 fw-extrabold text-brand-navy mb-3" style="font-family: var(--font-heading); line-height: 1.15; letter-spacing: -0.5px;">One Platform for <br class="d-none d-md-inline"><span class="text-brand-green">Social Impact</span></h1>
                    <p class="hero-text-in hero-text-delay-3 lead text-brand-gray mb-4" style="font-size: 1.15rem; line-height: 1.6;">Connect NGOs, Volunteers, and Donors to create real change in communities. Join hands to drive localized events, verification, and fundraising.</p>
                    <div class="hero-buttons-in d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                        <a href="register.php?role=user" class="btn btn-brand-success px-4 py-3 rounded-pill fw-bold shadow-sm"><i class="bi bi-person-plus-fill me-2"></i>Join as Volunteer</a>
                        <a href="register.php?role=ngo" class="btn btn-brand-outline-navy px-4 py-3 rounded-pill fw-bold bg-white"><i class="bi bi-building-add me-2"></i>Register NGO</a>
                        <a href="login.php" class="btn btn-brand-orange text-white px-4 py-3 rounded-pill fw-bold shadow-sm"><i class="bi bi-heart-fill me-2"></i>Donate Now</a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-illustration-container position-relative d-flex justify-content-center align-items-center">
                        <div class="decorative-blob blob-1"></div><div class="decorative-blob blob-2"></div>
                        <div class="hero-card-wrapper p-4 bg-white rounded-4 shadow-lg position-relative border border-light w-100 animate-hero animate-hero-delay-2">
                            <div class="hero-image-frame"><img src="<?php echo $images['hero_illustration']; ?>" alt="Volunteers working together for a greener world" class="logo-hero"></div>
                            <div class="floating-badge badge-top-left d-flex align-items-center p-3 bg-white rounded-3 shadow"><div class="icon-circle bg-light-green text-brand-green me-3"><i class="bi bi-check-circle-fill fs-5"></i></div><div><div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Trust Guarantee</div><span class="fw-bold text-brand-navy" style="font-size: 0.85rem;">100% Verified NGOs</span></div></div>
                            <div class="floating-badge badge-bottom-right d-flex align-items-center p-3 bg-white rounded-3 shadow"><div class="icon-circle bg-light-orange text-brand-orange me-3"><i class="bi bi-shield-lock-fill fs-5"></i></div><div><div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Secure Ledger</div><span class="fw-bold text-brand-navy" style="font-size: 0.85rem;">Transparent Funds</span></div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==========================================
         IMPACT STATS SECTION
         ========================================== -->
    <section class="stats-section py-5 bg-white border-bottom border-light">
        <div class="container">
            <div class="row g-4 justify-content-center">
                <?php foreach ($stats as $stat): ?>
                    <div class="col-6 col-md-4 col-lg">
                        <div class="stat-card p-4 text-center h-100 rounded-4 transition-all">
                            <div class="stat-icon-wrapper mb-3 mx-auto d-flex align-items-center justify-content-center rounded-circle" style="width: 58px; height: 58px; background-color: <?php echo $stat['color'] . '14'; ?>; color: <?php echo $stat['color']; ?>;">
                                <i class="bi <?php echo $stat['icon']; ?> fs-3"></i>
                            </div>
                            <h3 class="fw-extrabold mb-1 text-brand-navy" style="font-family: var(--font-heading); font-size: 1.85rem; letter-spacing: -0.5px;"
                                data-count-to="<?php echo $stat['count']; ?>"
                                data-count-prefix="<?php echo $stat['prefix'] ?? ''; ?>"
                                data-count-suffix="<?php echo $stat['suffix'] ?? ''; ?>"
                                data-count-format="<?php echo $stat['format'] ?? 'plain'; ?>">0</h3>
                            <p class="text-brand-gray mb-0 small fw-medium"><?php echo $stat['label']; ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ==========================================
         UPCOMING EVENTS SECTION (3 Event Cards)
         ========================================== -->
    <section id="events" class="py-5 impact-dark-section">
        <div class="home-3d-decor home-decor-events" aria-hidden="true">
            <span class="home-3d-sparkle"><i class="bi bi-stars"></i></span>
            <span class="home-3d-heart"><i class="bi bi-heart-fill"></i></span>
            <span class="home-3d-sparkle home-3d-sparkle--small"><i class="bi bi-star-fill"></i></span>
            <span class="home-3d-orb"><i class="bi bi-people-fill"></i></span>
        </div>
        <div class="container py-4">
            <!-- Section Header -->
            <div class="row mb-5 text-center">
                <div class="col-lg-6 mx-auto">
                    <span class="badge bg-white text-brand-green border border-green-subtle px-3 py-2 rounded-pill fw-semibold mb-2">
                        <i class="bi bi-calendar-check me-1"></i> Make a Difference
                    </span>
                    <h2 class="fw-bold text-brand-navy mb-3" style="font-family: var(--font-heading);">Upcoming Events</h2>
                    <p class="text-brand-gray mb-0">Join hands in localized community events hosted by verified NGOs. Claim your spot, participate, and build your social portfolio.</p>
                </div>
            </div>
            
            <!-- Cards Grid -->
            <div class="row g-4">
                <?php foreach ($events as $event): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden event-card">
                            <!-- Image Header -->
                            <div class="position-relative overflow-hidden" style="height: 200px;">
                                <img src="<?php echo $event['image']; ?>" class="w-100 h-100 object-fit-cover event-img" alt="<?php echo $event['title']; ?>">
                                <span class="badge bg-brand-green text-white position-absolute top-3 start-3 px-3 py-2 rounded-pill fw-semibold shadow-sm">
                                    <?php echo $event['category']; ?>
                                </span>
                            </div>
                            
                            <!-- Card Body Content -->
                            <div class="card-body p-4 d-flex flex-column">
                                <h5 class="card-title fw-bold text-brand-navy mb-3" style="font-family: var(--font-heading);"><?php echo $event['title']; ?></h5>
                                <p class="card-text text-brand-gray mb-4 small flex-grow-1" style="line-height: 1.6;"><?php echo $event['desc']; ?></p>
                                
                                <!-- Meta Details List -->
                                <div class="event-details-list border-top pt-3 border-light mb-4">
                                    <div class="d-flex align-items-center mb-2 text-brand-gray small">
                                        <i class="bi bi-calendar3 text-brand-navy me-2"></i>
                                        <span><?php echo $event['date']; ?></span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2 text-brand-gray small">
                                        <i class="bi bi-geo-alt-fill text-brand-orange me-2"></i>
                                        <span class="text-truncate"><?php echo $event['location']; ?></span>
                                    </div>
                                    <div class="d-flex align-items-center text-brand-gray small">
                                        <i class="bi bi-people-fill text-brand-green me-2"></i>
                                        <span><strong><?php echo $event['vols_joined']; ?></strong> / <?php echo $event['vols_needed']; ?> volunteers joined</span>
                                    </div>
                                </div>
                                
                                <!-- Seats Progress Bar -->
                                <?php 
                                $pct_filled = ($event['vols_needed'] > 0) ? ($event['vols_joined'] / $event['vols_needed']) * 100 : 0;
                                ?>
                                <div class="progress animate-progress mb-4" style="height: 6px; border-radius: 3px;">
                                    <div class="progress-bar bg-brand-green" role="progressbar" style="width: <?php echo $pct_filled; ?>%;" aria-valuenow="<?php echo $pct_filled; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    <i class="bi bi-people-fill progress-marker" style="--marker-color: #B97A57;" aria-hidden="true"></i>
                                </div>

                                <?php
                                $eventHref = !empty($event['id'])
                                    ? 'event-details.php?id=' . (int) $event['id']
                                    : 'login.php';
                                ?>
                                <a href="<?php echo htmlspecialchars($eventHref); ?>" class="btn btn-brand-outline-navy w-100 rounded-pill fw-semibold py-2">
                                    View Details <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <div class="impact-section-connector" aria-hidden="true"></div>

    <!-- ==========================================
         DONATION CAMPAIGNS SECTION (3 Cards)
         ========================================== -->
    <section id="campaigns" class="py-5 impact-dark-section">
        <div class="home-3d-decor home-decor-campaigns" aria-hidden="true">
            <span class="home-3d-sparkle"><i class="bi bi-stars"></i></span>
            <span class="home-3d-heart"><i class="bi bi-heart-fill"></i></span>
            <span class="home-3d-sparkle home-3d-sparkle--small"><i class="bi bi-star-fill"></i></span>
            <span class="home-3d-orb"><i class="bi bi-coin"></i></span>
        </div>
        <div class="container py-4">
            <!-- Section Header -->
            <div class="row mb-5 text-center">
                <div class="col-lg-6 mx-auto">
                    <span class="badge bg-brand-light text-brand-orange border border-orange-subtle px-3 py-2 rounded-pill fw-semibold mb-2">
                        <i class="bi bi-heart me-1"></i> Crowdfunding
                    </span>
                    <h2 class="fw-bold text-brand-navy mb-3" style="font-family: var(--font-heading);">Donation Campaigns</h2>
                    <p class="text-brand-gray mb-0">Directly sponsor key campaigns created by verified non-profits. Trace where every single rupee goes, from payment to delivery.</p>
                </div>
            </div>
            
            <!-- Cards Grid -->
            <div class="row g-4">
                <?php foreach ($campaigns as $camp): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden campaign-card">
                            <!-- Image Header -->
                            <div class="position-relative overflow-hidden" style="height: 200px;">
                                <img src="<?php echo $camp['image']; ?>" class="w-100 h-100 object-fit-cover campaign-img" alt="<?php echo $camp['title']; ?>">
                                <span class="badge bg-brand-orange text-white position-absolute top-3 start-3 px-3 py-2 rounded-pill fw-semibold shadow-sm">
                                    <?php echo $camp['category']; ?>
                                </span>
                            </div>
                            
                            <!-- Card Body Content -->
                            <div class="card-body p-4 d-flex flex-column">
                                <h5 class="card-title fw-bold text-brand-navy mb-3" style="font-family: var(--font-heading);"><?php echo $camp['title']; ?></h5>
                                <p class="card-text text-brand-gray mb-4 small flex-grow-1" style="line-height: 1.6;"><?php echo $camp['desc']; ?></p>
                                
                                <!-- Progress and Money Stats -->
                                <?php 
                                $pct_raised = ($camp['goal'] > 0) ? ($camp['raised'] / $camp['goal']) * 100 : 0;
                                $raised_fmt = "₹" . number_format($camp['raised'] / 100000, 1) . "L";
                                $goal_fmt = "₹" . number_format($camp['goal'] / 100000, 1) . "L";
                                ?>
                                <div class="campaign-progress-wrapper mb-4">
                                    <div class="d-flex justify-content-between text-brand-gray small mb-2">
                                        <span>Raised: <strong class="text-brand-navy"><?php echo $raised_fmt; ?></strong></span>
                                        <span>Goal: <strong><?php echo $goal_fmt; ?></strong></span>
                                    </div>
                                    <div class="progress animate-progress mb-2" style="height: 8px; border-radius: 4px;">
                                        <div class="progress-bar bg-brand-orange progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?php echo $pct_raised; ?>%;" aria-valuenow="<?php echo $pct_raised; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        <i class="bi bi-heart-fill progress-marker" style="--marker-color: #BC5434;" aria-hidden="true"></i>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-brand-light text-brand-orange fw-bold" style="font-size: 0.75rem;"><?php echo round($pct_raised); ?>% Funded</span>
                                    </div>
                                </div>
                                
                                <?php
                                $campaignHref = (!empty($camp['id']) && is_user_logged_in() && get_user_role() === 'donor')
                                    ? 'donor/donate-now.php?campaign_id=' . (int) $camp['id']
                                    : 'login.php';
                                ?>
                                <a href="<?php echo htmlspecialchars($campaignHref); ?>" class="btn btn-brand-orange w-100 rounded-pill fw-semibold py-2 text-white shadow-sm">
                                    Donate Now <i class="bi bi-heart-fill ms-1" style="font-size: 0.85rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ==========================================
         HOW IT WORKS SECTION (3 Steps)
         ========================================== -->
    <section class="py-5 bg-brand-light position-relative overflow-hidden">
        <div class="container py-4">
            <!-- Section Header -->
            <div class="row mb-5 text-center">
                <div class="col-lg-6 mx-auto">
                    <span class="badge bg-white text-brand-navy border border-navy-subtle px-3 py-2 rounded-pill fw-semibold mb-2">
                        <i class="bi bi-arrow-repeat me-1"></i> Workflow
                    </span>
                    <h2 class="fw-bold text-brand-navy mb-3" style="font-family: var(--font-heading);">How It Works</h2>
                    <p class="text-brand-gray mb-0">ImpactOne makes collaboration simple and transparent for everyone involved in social change.</p>
                </div>
            </div>
            
            <!-- Cards Row with timeline connector -->
            <div class="row g-4 position-relative">
                <div class="step-connector-line d-none d-lg-block"></div>
                
                <?php foreach ($steps as $step): ?>
                    <div class="col-lg-4 text-center position-relative z-1">
                        <div class="step-card p-4 rounded-4 bg-white border border-light h-100 transition-all shadow-sm">
                            <!-- Number badge -->
                            <div class="step-num-badge bg-brand-light text-brand-navy fw-bold mb-4 mx-auto rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px; border: 2px solid var(--color-navy); font-size: 1.05rem;">
                                <?php echo $step['num']; ?>
                            </div>
                            <!-- Icon Box -->
                            <div class="step-icon-box bg-brand-light mb-4 mx-auto d-flex align-items-center justify-content-center rounded-4" style="width: 76px; height: 76px;">
                                <i class="bi <?php echo $step['icon']; ?> fs-2 text-brand-navy"></i>
                            </div>
                            <h4 class="fw-bold text-brand-navy mb-3" style="font-family: var(--font-heading);"><?php echo $step['title']; ?></h4>
                            <p class="text-brand-gray mb-0 small px-xl-3" style="line-height: 1.6;"><?php echo $step['desc']; ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ==========================================
         FEATURES SECTION (6 Feature Cards Grid)
         ========================================== -->
    <section id="features" class="py-5 impact-dark-section">
        <div class="home-3d-decor home-decor-features" aria-hidden="true">
            <span class="home-3d-sparkle"><i class="bi bi-stars"></i></span>
            <span class="home-3d-heart"><i class="bi bi-heart-fill"></i></span>
            <span class="home-3d-sparkle home-3d-sparkle--small"><i class="bi bi-star-fill"></i></span>
            <span class="home-3d-orb"><i class="bi bi-patch-check-fill"></i></span>
        </div>
        <div class="container py-4">
            <!-- Section Header -->
            <div class="row mb-5 text-center">
                <div class="col-lg-6 mx-auto">
                    <span class="badge bg-brand-light text-brand-green border border-green-subtle px-3 py-2 rounded-pill fw-semibold mb-2">
                        <i class="bi bi-ui-checks me-1"></i> Rich Ecosystem
                    </span>
                    <h2 class="fw-bold text-brand-navy mb-3" style="font-family: var(--font-heading);">Key Features</h2>
                    <p class="text-brand-gray mb-0">Cutting-edge technologies integrated into one unified social ecosystem to drive authenticity and trust.</p>
                </div>
            </div>
            
            <!-- Grid Layout -->
            <div class="row g-4">
                <?php foreach ($features as $feat): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="feature-box p-4 rounded-4 border border-light h-100 transition-all d-flex align-items-start shadow-sm bg-white">
                            <!-- Icon wrapper -->
                            <div class="feature-icon-wrapper p-3 rounded-4 me-3 d-flex align-items-center justify-content-center flex-shrink-0" style="background-color: <?php echo $feat['bg_color']; ?>; color: <?php echo $feat['icon_color']; ?>; width: 56px; height: 56px;">
                                <i class="bi <?php echo $feat['icon']; ?> fs-3"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-brand-navy mb-2" style="font-family: var(--font-heading);"><?php echo $feat['title']; ?></h5>
                                <p class="text-brand-gray mb-0 small" style="line-height: 1.6;"><?php echo $feat['desc']; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ==========================================
         FINAL CALL TO ACTION SECTION
         ========================================== -->
    <section class="py-5 bg-brand-light">
        <div class="container py-4">
            <div class="cta-banner p-5 text-center text-white position-relative overflow-hidden shadow-lg" style="background: linear-gradient(135deg, #4E3629 0%, #2C1E17 100%);">
                <!-- Background visual accents -->
                <div class="cta-bg-shape shape-1"></div>
                <div class="cta-bg-shape shape-2"></div>
                <div class="cta-3d-decor" aria-hidden="true">
                    <span class="home-3d-heart"><i class="bi bi-heart-fill"></i></span>
                    <span class="home-3d-sparkle"><i class="bi bi-stars"></i></span>
                    <span class="home-3d-sparkle home-3d-sparkle--small"><i class="bi bi-star-fill"></i></span>
                </div>
                
                <!-- Inner Container -->
                <div class="position-relative z-1 py-4">
                    <h2 class="display-5 fw-extrabold mb-3" style="font-family: var(--font-heading);">Ready to Create Impact?</h2>
                    <p class="lead opacity-75 mb-4 mx-auto" style="max-width: 600px; font-size: 1.1rem; line-height: 1.6;">
                        Join thousands of verified organizations, dedicated volunteers, and generous sponsors to write a new story of collective action.
                    </p>
                    <div class="d-flex flex-wrap gap-3 justify-content-center">
                        <a href="register.php?role=user" class="btn btn-brand-orange px-5 py-3 rounded-pill fw-bold text-white shadow">
                            Get Started <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                        </a>
                        <a href="#events" class="btn btn-outline-light px-5 py-3 rounded-pill fw-bold">
                            View Events <i class="bi bi-calendar3 ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
</section>

<?php include 'includes/footer.php'; ?>
