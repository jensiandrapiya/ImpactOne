<?php
/**
 * ImpactOne reusable footer component.
 * Includes modern multi-column footer and newsletter area.
 */

// Determine project root URL path so local assets work from any page location.
$docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
$includesDir = str_replace('\\', '/', __DIR__);
$relativePath = str_replace($docRoot, '', $includesDir);
$relativePath = '/' . ltrim($relativePath, '/');
$projectRoot = dirname($relativePath);
$rootUrl = $projectRoot === '/' ? '' : rtrim($projectRoot, '/');

$currentYear = date('Y');
?>

<footer class="footer-section pt-5 pb-4">
    <div class="container">
        <div class="row gy-5">
            <div class="col-12 col-lg-4">
                <div class="footer-card">
                    <a href="<?php echo $rootUrl; ?>/index.php" class="d-inline-flex align-items-center gap-3 mb-3" aria-label="ImpactOne homepage">
                        <img src="<?php echo $rootUrl; ?>/assets/images/logo.png" alt="ImpactOne logo" width="42" height="42">
                        <div>
                            <h3 class="mb-1" style="color: #FFFFFF; font-size: 1.15rem;">ImpactOne</h3>
                            <p class="mb-0" style="color: rgba(248, 250, 252, 0.78); font-size: 0.92rem;">One Platform. Infinite Impact.</p>
                        </div>
                    </a>
                    <p class="footer-text">ImpactOne brings NGOs, volunteers, donors, and changemakers together with verified campaigns, secure participation, and meaningful impact tracking.</p>
                    <div class="d-flex flex-wrap align-items-center gap-3 mt-4 footer-social" aria-label="Social media links">
                        <a href="#" aria-label="Facebook" title="Facebook"><i class="bi bi-facebook fs-5"></i></a>
                        <a href="#" aria-label="Instagram" title="Instagram"><i class="bi bi-instagram fs-5"></i></a>
                        <a href="#" aria-label="LinkedIn" title="LinkedIn"><i class="bi bi-linkedin fs-5"></i></a>
                        <a href="#" aria-label="Twitter" title="Twitter"><i class="bi bi-twitter fs-5"></i></a>
                        <a href="#" aria-label="GitHub" title="GitHub"><i class="bi bi-github fs-5"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="footer-card">
                    <h4 class="footer-title">Quick Links</h4>
                    <ul class="footer-list">
                        <li><a href="<?php echo $rootUrl; ?>/index.php">Home</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/about.php">About</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/ngo-list.php">NGOs</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/events.php">Events</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/campaigns.php">Campaigns</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/contact.php">Contact</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="footer-card">
                    <h4 class="footer-title">Resources</h4>
                    <ul class="footer-list">
                        <li><a href="<?php echo $rootUrl; ?>/login.php">Become Volunteer</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/register.php">Register NGO</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/donate.php">Donate</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/certificates.php">Certificates</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/leaderboard.php">Leaderboard</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/privacy.php">Privacy Policy</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/terms.php">Terms</a></li>
                        <li><a href="<?php echo $rootUrl; ?>/faq.php">FAQ</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-12 col-md-12 col-lg-3">
                <div class="footer-card">
                    <h4 class="footer-title">Contact</h4>
                    <p class="footer-text mb-3">123 Impact Avenue, Community Circle, New Delhi, India</p>
                    <p class="footer-text mb-1"><strong>Phone:</strong> +91 98765 43210</p>
                    <p class="footer-text mb-1"><strong>Email:</strong> <a href="mailto:info@impactone.org">info@impactone.org</a></p>
                    <p class="footer-text mb-3"><strong>Hours:</strong> Mon - Sat, 9:00 AM - 7:00 PM</p>
                    <div class="ratio ratio-16x9 rounded-4 overflow-hidden" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.12);">
                        <iframe
                            src="https://www.google.com/maps?q=New%20Delhi%2C%20India&output=embed"
                            title="ImpactOne location in New Delhi"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            style="border: 0; filter: saturate(.78) contrast(.95);"
                            allowfullscreen>
                        </iframe>
                    </div>
                </div>
            </div>
            
        </div>
        <div class="footer-bottom text-center mt-4 pt-3">
            <p>© <?php echo $currentYear; ?> ImpactOne. All Rights Reserved.</p>
        </div>
    </div>
</footer>

<!-- Page-specific footer scripts -->
<?php echo $pageScripts ?? ''; ?>

<!-- Bootstrap 5 JS Bundle CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-srQvJw6Q5w2aKhrbDaH5M3k9oyM5fN7GkGKc79ryH2643Jc4J8i0JjsODaLPU5xs" crossorigin="anonymous"></script>
<!-- Shared scroll, counter, and progress animations -->
<script src="<?php echo $rootUrl; ?>/assets/js/animations.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var navbar = document.querySelector('.navbar-custom');
        var offsetTrigger = 20;

        function onScroll() {
            if (window.scrollY > offsetTrigger) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        }

        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    });
</script>
</body>
</html>
