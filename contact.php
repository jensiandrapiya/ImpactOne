<?php
/**
 * ImpactOne — Contact and Platform Support (contact.php)
 * Dynamic contact form with database logging, FAQs, and contact credentials from settings.
 */
require_once __DIR__ . '/config/app.php';

$pageTitle = 'ImpactOne | Contact Us';
$error = '';
$success = '';

// Load phone and email settings
$contactEmail = 'info@impactone.org';
$contactPhone = '+91 98765 43210';
try {
    $stmt = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = ?");
    $stmt->execute(['contact_email']);
    $val = $stmt->fetchColumn();
    if ($val) $contactEmail = $val;

    $stmt->execute(['contact_phone']);
    $val = $stmt->fetchColumn();
    if ($val) $contactPhone = $val;
} catch (Exception $e) {
    error_log("Failed to load setting values: " . $e->getMessage());
}

// Handle Form POST Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf_token($csrf)) {
        $error = 'Security check failed. Try again.';
    } elseif (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = 'Please fill in all the required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message, status) VALUES (?, ?, ?, ?, 'unread')");
            $stmt->execute([$name, $email, $subject, $message]);
            
            $success = 'Thank you! Your message has been sent successfully. Our support team will contact you shortly.';
            // Reset input values
            $name = $email = $subject = $message = '';
        } catch (Exception $e) {
            $error = 'Database error: Could not log message. Please try again.';
        }
    }
}

$pageStyles = <<<'CSS'
    .contact-hero-art { position: absolute; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; }
    .contact-hero-art > * { position: absolute; display: grid; place-items: center; }
    .contact-phone { right: clamp(2rem, 10vw, 11rem); bottom: 1.1rem; width: 5rem; height: 7.6rem; border: 2px solid rgba(255,249,241,.36); border-radius: 1.25rem; color: #fff9f1; background: linear-gradient(145deg, #d18a65, #7b432d); box-shadow: inset 7px 7px 12px rgba(255,255,255,.22), inset -8px -8px 14px rgba(69,30,18,.26), 13px 16px 0 rgba(81,40,25,.55), 0 17px 25px rgba(0,0,0,.22); transform: rotate(10deg); animation: contactPhoneFloat 5.2s ease-in-out infinite; }
    .contact-phone i { font-size: 2.7rem; filter: drop-shadow(0 5px 3px rgba(0,0,0,.24)); }
    .contact-bubble { border: 1px solid rgba(255,249,241,.33); border-radius: 1rem 1rem 1rem .3rem; color: #fff9f1; background: linear-gradient(145deg, #6e9a71, #294b38); box-shadow: inset 5px 5px 9px rgba(255,255,255,.16), inset -6px -6px 10px rgba(8,28,19,.28), 0 10px 17px rgba(0,0,0,.2); }
    .contact-bubble i { font-size: 1.35rem; filter: drop-shadow(0 4px 3px rgba(0,0,0,.2)); }
    .contact-bubble-one { right: clamp(7.5rem, 16vw, 18rem); top: 2.5rem; width: 3rem; height: 2.65rem; animation: contactBubbleFloat 3.7s ease-in-out infinite; }
    .contact-bubble-two { right: clamp(1rem, 5vw, 6rem); top: 4rem; width: 2.25rem; height: 2.05rem; background: linear-gradient(145deg, #d18a65, #91492f); animation: contactBubbleFloat 4.3s ease-in-out 1s infinite; }
    .contact-envelope { left: clamp(2rem, 10vw, 11rem); bottom: 2.1rem; width: 3.65rem; height: 2.7rem; border: 1px solid rgba(255,249,241,.35); border-radius: .65rem; color: #fff9f1; background: linear-gradient(145deg, #c8764e, #6f3828); box-shadow: inset 5px 5px 9px rgba(255,255,255,.16), 0 11px 17px rgba(0,0,0,.2); animation: contactEnvelopeFloat 4.8s ease-in-out .4s infinite; }
    .contact-envelope i { font-size: 1.55rem; filter: drop-shadow(0 4px 3px rgba(0,0,0,.2)); }
    .contact-hero-art ~ h1, .contact-hero-art ~ p { position: relative; z-index: 1; }
    @keyframes contactPhoneFloat { 50% { transform: translateY(-13px) rotate(4deg); } }
    @keyframes contactBubbleFloat { 50% { transform: translateY(-11px) scale(1.08); } }
    @keyframes contactEnvelopeFloat { 50% { transform: translate(7px, -8px) rotate(-5deg); } }
    @media (max-width: 767.98px) { .contact-hero-art { opacity: .34; } .contact-phone { right: -.85rem; } .contact-envelope { left: -.75rem; } .contact-bubble-two { display: none; } }
    @media (prefers-reduced-motion: reduce) { .contact-hero-art * { animation: none !important; } }
CSS;

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5 mt-5">
    <!-- Header -->
    <div class="text-center mb-5 mt-3 page-intro page-intro-dark">
        <div class="contact-hero-art" aria-hidden="true">
            <span class="contact-phone"><i class="bi bi-phone-fill"></i></span>
            <span class="contact-bubble contact-bubble-one"><i class="bi bi-chat-dots-fill"></i></span>
            <span class="contact-bubble contact-bubble-two"><i class="bi bi-heart-fill"></i></span>
            <span class="contact-envelope"><i class="bi bi-envelope-fill"></i></span>
        </div>
        <h1 class="fw-bold text-brand-navy mb-2" style="color: #4E3629;">Get In Touch</h1>
        <p class="text-muted col-md-8 mx-auto">Have questions about joining events, setting up NGO profiles, or donation billing? Drop us a message.</p>
    </div>

    <div class="row g-4 mb-5">
        <!-- Contact Information Details -->
        <div class="col-lg-4">
            <div class="d-flex flex-column gap-3 h-100">
                <div class="card border-0 shadow-sm rounded-4 p-4 flex-grow-1 motion-card" style="background: var(--color-white);">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="bg-primary-subtle text-primary rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-telephone fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-brand-navy">Phone Support</h6>
                            <span class="small text-muted">Mon-Sat (9am - 6pm)</span>
                        </div>
                    </div>
                    <p class="fw-semibold text-brand-navy mb-0"><?php echo htmlspecialchars($contactPhone); ?></p>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4 flex-grow-1 motion-card" style="background: var(--color-white);">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="bg-success-subtle text-success rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-envelope fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-brand-navy">Email Inquiries</h6>
                            <span class="small text-muted">24/7 Response time</span>
                        </div>
                    </div>
                    <p class="fw-semibold text-brand-green mb-0" style="color: #B97A57;"><a href="mailto:<?php echo htmlspecialchars($contactEmail); ?>"><?php echo htmlspecialchars($contactEmail); ?></a></p>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4 flex-grow-1 motion-card" style="background: var(--color-white);">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="bg-warning-subtle text-warning rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; color: #BC5434 !important;">
                            <i class="bi bi-geo-alt fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-brand-navy">Main Office</h6>
                            <span class="small text-muted">Headquarters</span>
                        </div>
                    </div>
                    <p class="small text-muted mb-0">123 Impact Avenue, Community Circle, New Delhi, India</p>
                </div>
            </div>
        </div>

        <!-- Contact Form Panel -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 motion-card" style="background: var(--color-white);">
                <h4 class="fw-bold text-brand-navy mb-4" style="color: #4E3629;">Send Us a Message</h4>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-4 py-2 px-3 border-0 small mb-3"><?php echo htmlspecialchars($error); ?></div>
                <?php elseif ($success): ?>
                    <div class="alert alert-success rounded-4 py-2 px-3 border-0 small mb-3"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" action="contact.php" class="row g-3">
                    <?php csrf_field(); ?>
                    
                    <div class="col-md-6">
                        <label for="name" class="form-label small fw-semibold text-muted">Your Name</label>
                        <input type="text" class="form-control bg-light border-0 py-2.5 rounded-3 shadow-none" id="name" name="name" 
                               value="<?php echo htmlspecialchars($name ?? ''); ?>" placeholder="John Doe" required>
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label small fw-semibold text-muted">Email Address</label>
                        <input type="email" class="form-control bg-light border-0 py-2.5 rounded-3 shadow-none" id="email" name="email" 
                               value="<?php echo htmlspecialchars($email ?? ''); ?>" placeholder="john@example.com" required>
                    </div>

                    <div class="col-12">
                        <label for="subject" class="form-label small fw-semibold text-muted">Subject</label>
                        <input type="text" class="form-control bg-light border-0 py-2.5 rounded-3 shadow-none" id="subject" name="subject" 
                               value="<?php echo htmlspecialchars($subject ?? ''); ?>" placeholder="e.g. Account activation issue..." required>
                    </div>

                    <div class="col-12">
                        <label for="message" class="form-label small fw-semibold text-muted">Message Detail</label>
                        <textarea class="form-control bg-light border-0 py-2.5 rounded-3 shadow-none" id="message" name="message" rows="5" 
                                  placeholder="Write details of your query..." required><?php echo htmlspecialchars($message ?? ''); ?></textarea>
                    </div>

                    <div class="col-12 d-grid mt-4">
                        <button type="submit" class="btn btn-brand-success py-3 rounded-pill text-white fw-bold shadow-sm" style="background-color: #B97A57; border: none;">
                            Submit Message <i class="bi bi-send ms-2"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Accordion FAQ section -->
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 motion-card" style="background: var(--color-white);">
        <h4 class="fw-bold text-brand-navy mb-4 text-center" style="color: #4E3629;">Frequently Asked Questions</h4>
        <div class="accordion accordion-flush" id="faqAccordion">
            <div class="accordion-item border-0 bg-transparent mb-3">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed rounded-4 bg-light border-0 shadow-none fw-semibold text-brand-navy" type="button" data-bs-toggle="collapse" data-bs-target="#faqOne">
                        How do I earn community service certificates?
                    </button>
                </h2>
                <div id="faqOne" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                    <div class="accordion-body text-muted small leading-relaxed">
                        To earn a certificate, you must join an event, participate on-site, and be marked as attended by the NGO coordinators. The system will then automatically issue your verified service certificate.
                    </div>
                </div>
            </div>

            <div class="accordion-item border-0 bg-transparent mb-3">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed rounded-4 bg-light border-0 shadow-none fw-semibold text-brand-navy" type="button" data-bs-toggle="collapse" data-bs-target="#faqTwo">
                        Are donation channels on ImpactOne secure?
                    </button>
                </h2>
                <div id="faqTwo" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                    <div class="accordion-body text-muted small leading-relaxed">
                        Yes, all financial donation transactions are secured through end-to-end encrypted payment integrations. For material item donations, the physical delivery is verified directly by the NGO.
                    </div>
                </div>
            </div>

            <div class="accordion-item border-0 bg-transparent mb-0">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed rounded-4 bg-light border-0 shadow-none fw-semibold text-brand-navy" type="button" data-bs-toggle="collapse" data-bs-target="#faqThree">
                        How is my NGO verified on the platform?
                    </button>
                </h2>
                <div id="faqThree" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                    <div class="accordion-body text-muted small leading-relaxed">
                        When you register an NGO profile, you upload registration certificates. The platform Super Admin verifies these documents before approving your profile.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
