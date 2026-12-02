<?php
/**
 * ImpactOne - Community Service Exchange Website
 * About Page (about.php)
 */

$pageTitle = 'About Us | ImpactOne';
$pageStyles = <<<'CSS'
    .hero-section {
        background: linear-gradient(135deg, rgba(78, 54, 41, 0.08), rgba(185, 122, 87, 0.05));
        padding: 8rem 0 5rem;
        position: relative;
        overflow: hidden;
    }
    .about-hero-decor {
        position: absolute;
        inset: 0;
        z-index: 0;
        overflow: hidden;
        pointer-events: none;
    }
    .hero-section .container { position: relative; z-index: 1; }
    .about-hero-orb {
        position: absolute;
        display: grid;
        place-items: center;
        border: 1px solid rgba(255, 249, 241, .28);
        border-radius: 32% 68% 58% 42% / 39% 38% 62% 61%;
        background: linear-gradient(145deg, rgba(255, 249, 241, .32), rgba(185, 122, 87, .18) 45%, rgba(13, 28, 22, .18));
        box-shadow: inset 9px 9px 16px rgba(255, 255, 255, .2), inset -12px -12px 20px rgba(13, 28, 22, .25), 0 22px 35px rgba(0, 0, 0, .2);
        transform-style: preserve-3d;
        will-change: transform;
    }
    .about-hero-orb i {
        color: #fff9f1;
        filter: drop-shadow(0 5px 3px rgba(0, 0, 0, .3));
        transform: translateZ(20px);
    }
    .about-hero-hands {
        top: 17%;
        left: clamp(1.25rem, 7vw, 8rem);
        width: clamp(5.7rem, 11vw, 9rem);
        height: clamp(5.7rem, 11vw, 9rem);
        animation: aboutHandsFloat 7s ease-in-out infinite;
    }
    .about-hero-hands i { font-size: clamp(2.7rem, 5.2vw, 4.5rem); }
    .about-hero-heart {
        right: clamp(1rem, 8vw, 9rem);
        bottom: 16%;
        width: clamp(4rem, 7.4vw, 6.25rem);
        height: clamp(4rem, 7.4vw, 6.25rem);
        border-radius: 50% 44% 53% 47%;
        background: linear-gradient(145deg, #ffb09a, #bc5434 55%, #7d2f25);
        animation: aboutHeartFloat 5.5s ease-in-out .8s infinite;
    }
    .about-hero-heart i { font-size: clamp(1.75rem, 3.3vw, 2.8rem); }
    .about-sparkle {
        position: absolute;
        color: #f8d990;
        filter: drop-shadow(0 5px 7px rgba(0, 0, 0, .28));
        animation: aboutSparkle 3.8s ease-in-out infinite;
    }
    .about-sparkle i { display: block; }
    .about-sparkle-one { top: 23%; left: 21%; font-size: clamp(1.5rem, 3vw, 2.5rem); animation-delay: .4s; }
    .about-sparkle-two { right: 20%; top: 22%; color: #fff9f1; font-size: clamp(1.15rem, 2.3vw, 1.9rem); animation-delay: 1.5s; }
    .about-sparkle-three { bottom: 20%; left: 19%; color: #efac75; font-size: clamp(1rem, 2vw, 1.7rem); animation-delay: 2.4s; }
    @keyframes aboutHandsFloat {
        0%, 100% { transform: translate3d(0, 0, 0) rotate(-11deg); }
        50% { transform: translate3d(11px, -17px, 20px) rotate(8deg); }
    }
    @keyframes aboutHeartFloat {
        0%, 100% { transform: translate3d(0, 0, 0) rotate(10deg) scale(1); }
        50% { transform: translate3d(-10px, -20px, 22px) rotate(-5deg) scale(1.08); }
    }
    @keyframes aboutSparkle {
        0%, 100% { transform: scale(.7) rotate(0); opacity: .48; }
        50% { transform: scale(1.18) rotate(20deg); opacity: 1; }
    }
    .hero-section .badge {
        background-color: rgba(255, 255, 255, 0.95);
        color: #4E3629;
        border: 1px solid rgba(78, 54, 41, 0.12);
    }
    .section-padding {
        padding: 5rem 0;
    }
    .feature-card,
    .summary-card {
        border-radius: 1.5rem;
        border: 1.5px solid rgba(78, 54, 41, 0.24);
        background-color: var(--color-white);
        box-shadow: 0 16px 32px rgba(47, 31, 23, 0.14);
    }
    .about-impact-visual {
        position: relative;
        isolation: isolate;
        max-width: 480px;
        margin: 0 auto;
        padding: .75rem;
        border-radius: 1.55rem;
        background: radial-gradient(circle at 25% 20%, rgba(246, 193, 143, .48), transparent 31%), linear-gradient(135deg, #193026, #0D1C16);
        box-shadow: 0 24px 46px rgba(47, 31, 23, .22);
        animation: aboutVisualFloat 6s ease-in-out infinite;
    }
    .about-impact-visual::before,
    .about-impact-visual::after {
        content: '';
        position: absolute;
        z-index: -1;
        border: 1px solid rgba(185, 122, 87, .58);
        border-radius: 50%;
    }
    .about-impact-visual::before { width: 76%; height: 28%; top: 10%; left: 12%; transform: rotate(-13deg); }
    .about-impact-visual::after { width: 62%; height: 23%; bottom: 8%; right: 8%; border-color: rgba(188, 84, 52, .54); transform: rotate(18deg); }
    .about-impact-image {
        display: block;
        width: 100%;
        aspect-ratio: 3 / 2;
        object-fit: cover;
        border: 1px solid rgba(255, 249, 241, .22);
        border-radius: 1.35rem;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08);
    }
    .about-impact-visual:hover { animation-play-state: paused; transform: translateY(-8px) scale(1.015); }
    .about-impact-tag {
        position: absolute;
        right: 1.35rem;
        bottom: 1.35rem;
        padding: .5rem .75rem;
        border: 1px solid rgba(255, 249, 241, .25);
        border-radius: 999px;
        color: #FFF9F1;
        background: rgba(13, 28, 22, .82);
        box-shadow: 0 10px 22px rgba(0, 0, 0, .28);
        font-size: .78rem;
        font-weight: 700;
        backdrop-filter: blur(7px);
    }
    @keyframes aboutVisualFloat { 0%, 100% { transform: translateY(0) rotate(-1deg); } 50% { transform: translateY(-13px) rotate(1deg); } }
    @media (prefers-reduced-motion: reduce) {
        .about-impact-visual,
        .about-hero-orb,
        .about-sparkle { animation: none; }
    }
    @media (max-width: 767.98px) {
        .about-hero-hands { left: -1.2rem; top: 10%; opacity: .66; }
        .about-hero-heart { right: -1rem; bottom: 10%; opacity: .72; }
        .about-sparkle-one { left: 13%; }
        .about-sparkle-two { right: 12%; }
        .about-sparkle-three { display: none; }
    }
    .feature-icon {
        width: 64px;
        height: 64px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 1.2rem;
    }
    .about-workflow-section {
        position: relative;
        overflow: hidden;
        isolation: isolate;
    }
    .about-workflow-section .container { position: relative; z-index: 1; }
    .about-workflow-decor { position: absolute; inset: 0; z-index: 0; pointer-events: none; }
    .about-workflow-decor > * { position: absolute; display: grid; place-items: center; }
    .about-workflow-heart {
        left: clamp(1.5rem, 8vw, 9rem);
        top: 3.5rem;
        width: 58px;
        height: 58px;
        border: 1px solid rgba(255,249,241,.34);
        border-radius: 50%;
        color: #fff9f1;
        background: linear-gradient(145deg, #ec937a, #b34835 58%, #7a2d23);
        box-shadow: inset 7px 7px 11px rgba(255,255,255,.22), inset -8px -8px 12px rgba(82,26,18,.28), 0 15px 22px rgba(0,0,0,.24);
        animation: aboutWorkflowHeart 4.6s ease-in-out infinite;
    }
    .about-workflow-heart i { font-size: 1.8rem; filter: drop-shadow(0 4px 3px rgba(0,0,0,.22)); }
    .about-workflow-sparkle { color: #f8d990; filter: drop-shadow(0 7px 6px rgba(0,0,0,.24)); animation: aboutWorkflowSparkle 3.4s ease-in-out infinite; }
    .about-workflow-sparkle i { font-size: 2.1rem; }
    .about-workflow-sparkle-one { right: clamp(2rem, 9vw, 10rem); top: 4.5rem; }
    .about-workflow-sparkle-two { left: clamp(4rem, 16vw, 18rem); bottom: 3.4rem; animation-delay: 1.2s; }
    .about-workflow-sparkle-two i { font-size: 1.25rem; }
    .about-workflow-orb {
        right: clamp(2rem, 8vw, 9rem);
        bottom: 2.5rem;
        width: 70px;
        height: 70px;
        border: 1px solid rgba(255,249,241,.3);
        border-radius: 34% 66% 54% 46%;
        color: #fff9f1;
        background: linear-gradient(145deg, #6f9e73, #264c3a);
        box-shadow: inset 8px 8px 13px rgba(255,255,255,.18), inset -9px -9px 14px rgba(7,27,18,.28), 0 17px 24px rgba(0,0,0,.22);
        transform: rotate(-12deg);
        animation: aboutWorkflowOrb 5.8s ease-in-out .6s infinite;
    }
    .about-workflow-orb i { font-size: 2rem; filter: drop-shadow(0 5px 3px rgba(0,0,0,.22)); }
    @keyframes aboutWorkflowHeart { 50% { transform: translateY(-13px) rotate(-8deg) scale(1.1); } }
    @keyframes aboutWorkflowSparkle { 50% { transform: translateY(-9px) rotate(20deg) scale(1.25); opacity: .72; } }
    @keyframes aboutWorkflowOrb { 50% { transform: translate(7px, -13px) rotate(7deg); } }
    @media (max-width: 767.98px) { .about-workflow-decor { opacity: .35; } .about-workflow-orb, .about-workflow-sparkle-two { display: none; } .about-workflow-heart { left: -.7rem; } .about-workflow-sparkle-one { right: -.5rem; } }
    @media (prefers-reduced-motion: reduce) { .about-workflow-decor * { animation: none !important; } }
CSS;

$pageScripts = '';

include 'includes/header.php';
?>

<main class="page-body">
    <section class="hero-section impact-dark-hero text-center">
        <div class="about-hero-decor" aria-hidden="true">
            <div class="about-hero-orb about-hero-hands"><i class="bi bi-people-fill"></i></div>
            <div class="about-hero-orb about-hero-heart"><i class="bi bi-heart-fill"></i></div>
            <span class="about-sparkle about-sparkle-one"><i class="bi bi-stars"></i></span>
            <span class="about-sparkle about-sparkle-two"><i class="bi bi-star-fill"></i></span>
            <span class="about-sparkle about-sparkle-three"><i class="bi bi-stars"></i></span>
        </div>
        <div class="container">
            <span class="badge rounded-pill px-3 py-2 mb-4 animate-hero"><i class="bi bi-lightning-charge-fill me-2"></i>About ImpactOne</span>
            <h1 class="display-4 fw-bold mb-3 hero-title-reveal">A trusted platform for NGOs, volunteers, donors, and admins.</h1>
            <p class="lead mx-auto animate-hero animate-hero-delay-2" style="max-width: 700px; line-height: 1.8;">ImpactOne makes community service more transparent, verified, and easy to join. We connect causes with people and resources through secure, modern workflows.</p>
        </div>
    </section>

    <section class="section-padding bg-white">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <h2 class="fw-bold mb-4">Why ImpactOne Exists</h2>
                    <p class="text-muted mb-4">Many committed volunteers and donors are eager to help, but they struggle to find verified NGOs and trustworthy campaigns. ImpactOne closes that gap by providing a single platform where every project is visible, audited, and easy to participate in.</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="summary-card p-4">
                                <h5 class="fw-semibold mb-2">Verified NGOs</h5>
                                <p class="text-muted small mb-0">Only authenticated non-profits with reviewed campaigns are shown to users.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="summary-card p-4">
                                <h5 class="fw-semibold mb-2">Transparent Donations</h5>
                                <p class="text-muted small mb-0">Track exactly where funds and goods are sent, with clear status updates.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <div class="about-impact-visual">
                        <img src="assets/images/about-impact-volunteers.png" alt="ImpactOne volunteers, children, books, and a globe representing community impact" class="about-impact-image">
                        <span class="about-impact-tag"><i class="bi bi-heart-fill me-1"></i> Together for impact</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-padding bg-light about-workflow-section">
        <div class="about-workflow-decor" aria-hidden="true">
            <span class="about-workflow-heart"><i class="bi bi-heart-fill"></i></span>
            <span class="about-workflow-sparkle about-workflow-sparkle-one"><i class="bi bi-stars"></i></span>
            <span class="about-workflow-sparkle about-workflow-sparkle-two"><i class="bi bi-star-fill"></i></span>
            <span class="about-workflow-orb"><i class="bi bi-people-fill"></i></span>
        </div>
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-lg-8 mx-auto">
                    <span class="badge rounded-pill bg-success bg-opacity-10 text-success px-3 py-2 mb-3"><i class="bi bi-gear-fill me-1"></i> How It Works</span>
                    <h2 class="fw-bold">Simple workflows for every role</h2>
                    <p class="text-muted">ImpactOne supports NGOs posting campaigns, volunteers joining events, donors contributing resources, and admins verifying success.</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card p-4 h-100">
                        <div class="feature-icon mb-3" style="background: rgba(185, 122, 87, 0.12); color: #B97A57;"><i class="bi bi-file-earmark-plus-fill fs-4"></i></div>
                        <h5 class="fw-semibold mb-2">Post Verified Campaigns</h5>
                        <p class="text-muted small mb-0">NGOs can publish events and funding needs with clear goals and deadlines.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card p-4 h-100">
                        <div class="feature-icon mb-3" style="background: rgba(78, 54, 41, 0.08); color: #4E3629;"><i class="bi bi-people-fill fs-4"></i></div>
                        <h5 class="fw-semibold mb-2">Join Volunteer Events</h5>
                        <p class="text-muted small mb-0">Volunteers discover nearby service opportunities and sign up instantly.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card p-4 h-100">
                        <div class="feature-icon mb-3" style="background: rgba(188, 84, 52, 0.12); color: #BC5434;"><i class="bi bi-gift-fill fs-4"></i></div>
                        <h5 class="fw-semibold mb-2">Support Causes Securely</h5>
                        <p class="text-muted small mb-0">Donors contribute with confidence and receive donation tracking information.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-padding bg-white text-center">
        <div class="container">
            <h2 class="fw-bold mb-4">A platform built for trust and impact</h2>
            <p class="text-muted mb-4">ImpactOne combines verified user roles, campaign transparency, and service tracking to make every contribution count.</p>
            <a href="register.php" class="btn btn-success btn-lg rounded-pill px-5 me-3">Join Now</a>
            <a href="events.php" class="btn btn-outline-secondary btn-lg rounded-pill px-5">Explore Events</a>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
