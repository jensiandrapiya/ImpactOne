<?php
/**
 * ImpactOne — Event Details (event-details.php)
 * Displays detailed information about a volunteer event and allows volunteers to apply.
 */
require_once __DIR__ . '/config/app.php';

$eventId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch event details
try {
    $stmt = $pdo->prepare("SELECT e.*, n.org_name, n.logo AS ngo_logo, n.city AS ngo_city, n.description AS ngo_desc 
                          FROM events e
                          JOIN ngos n ON e.ngo_id = n.id
                          WHERE e.id = ?");
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();
} catch (Exception $e) {
    $event = null;
}

if (!$event) {
    set_flash_message('error', 'Event not found.');
    redirect('events.php');
}

// Check volunteer's application status if logged in
$application = null;
$isVolunteer = false;

if (is_user_logged_in() && get_user_role() === 'volunteer') {
    $isVolunteer = true;
    $volId = $_SESSION['user_id'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM event_applications WHERE event_id = ? AND volunteer_id = ?");
        $stmt->execute([$eventId, $volId]);
        $application = $stmt->fetch();
    } catch (Exception $e) {
        error_log("Failed to load application status: " . $e->getMessage());
    }
}

// Handle application submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'join_event') {
    // CSRF verification
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('error', 'Security check failed. Please try again.');
        redirect("event-details.php?id=$eventId");
    }
    
    if (!$isVolunteer) {
        set_flash_message('error', 'Only logged-in volunteers can join events.');
        redirect("login.php?role=volunteer&redirect=event-details.php?id=$eventId");
    }
    
    // Check if event is full
    if ($event['vols_joined'] >= $event['vols_needed']) {
        set_flash_message('error', 'This event is already full.');
        redirect("event-details.php?id=$eventId");
    }
    
    // Insert application
    try {
        $stmt = $pdo->prepare("INSERT INTO event_applications (event_id, volunteer_id, status) VALUES (?, ?, 'pending')");
        $stmt->execute([$eventId, $_SESSION['user_id']]);
        notify_user($pdo, (int) $event['ngo_id'], 'ngo', 'New volunteer application', 'A volunteer applied for ' . $event['title'] . '.');
        notify_user($pdo, (int) $_SESSION['user_id'], 'user', 'Event application submitted', 'Your application for ' . $event['title'] . ' is pending NGO review.');
        
        // Log activity
        log_activity($pdo, $_SESSION['user_id'], 'user', 'Applied for Event', 'Event ID: ' . $eventId);
        
        set_flash_message('success', 'Your application has been submitted successfully and is pending NGO approval.');
    } catch (Exception $e) {
        set_flash_message('error', 'Could not apply: ' . $e->getMessage());
    }
    
    redirect("event-details.php?id=$eventId");
}

$volsNeeded = (int)$event['vols_needed'];
$volsJoined = (int)$event['vols_joined'];
$seatsLeft = max(0, $volsNeeded - $volsJoined);
$percentJoined = $volsNeeded > 0 ? round(($volsJoined / $volsNeeded) * 100) : 100;
$percentJoined = min(100, $percentJoined);

$pageTitle = "ImpactOne | " . $event['title'];
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5 mt-5">
    <div class="row g-4 mt-3">
        <!-- Main details panel -->
        <div class="col-lg-8">
            <!-- Event Header card -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" style="background: var(--color-white);">
                <img src="<?php echo htmlspecialchars(upload_url($event['image'] ?? 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=800&q=80'), ENT_QUOTES, 'UTF-8'); ?>" 
                     alt="Event Banner" style="width: 100%; height: 350px; object-fit: cover;">
                <div class="card-body p-4 p-md-5">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1.5 fs-7">
                            <i class="bi bi-tag-fill me-1"></i><?php echo htmlspecialchars($event['category']); ?>
                        </span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1.5 fs-7">
                            <i class="bi bi-geo-alt-fill me-1"></i><?php echo htmlspecialchars($event['location']); ?>
                        </span>
                    </div>
                    
                    <h2 class="fw-bold text-brand-navy mb-4" style="color: #4E3629;"><?php echo htmlspecialchars($event['title']); ?></h2>
                    
                    <h5 class="fw-bold text-brand-navy mb-3"><i class="bi bi-file-earmark-text me-2 text-brand-green" style="color: #B97A57;"></i>Event Description</h5>
                    <p class="text-muted leading-relaxed" style="white-space: pre-wrap; font-size: 0.95rem;"><?php echo htmlspecialchars($event['description']); ?></p>
                </div>
            </div>

            <!-- FAQ/Volunteer code of conduct -->
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4" style="background: var(--color-white);">
                <h5 class="fw-bold text-brand-navy mb-4"><i class="bi bi-shield-check me-2 text-brand-green" style="color: #B97A57;"></i>Volunteer Guidelines</h5>
                <div class="accordion accordion-flush" id="guidelinesAccordion">
                    <div class="accordion-item border-0 bg-transparent mb-2">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed rounded-3 bg-light border-0 shadow-none fw-semibold small text-brand-navy" type="button" data-bs-toggle="collapse" data-bs-target="#guidelineOne">
                                1. Punctuality & Availability
                            </button>
                        </h2>
                        <div id="guidelineOne" class="accordion-collapse collapse" data-bs-parent="#guidelinesAccordion">
                            <div class="accordion-body text-muted small">
                                Please report to the coordinates at least 15 minutes before the scheduled time. If you cannot attend, cancel your registration early so another volunteer can join.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item border-0 bg-transparent mb-2">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed rounded-3 bg-light border-0 shadow-none fw-semibold small text-brand-navy" type="button" data-bs-toggle="collapse" data-bs-target="#guidelineTwo">
                                2. Attendance Verification
                            </button>
                        </h2>
                        <div id="guidelineTwo" class="accordion-collapse collapse" data-bs-parent="#guidelinesAccordion">
                            <div class="accordion-body text-muted small">
                                Once on-site, participate in the event. The NGO coordinators will mark you as attended in their dashboard to verify your participation and award your service credits.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Join Form / Details -->
        <div class="col-lg-4">
            <!-- Join CTA Card -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 text-center" style="background: var(--color-white);">
                <h5 class="fw-bold text-brand-navy mb-3" style="color: #4E3629;">Volunteering Status</h5>
                
                <div class="my-4">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Joined: <strong><?php echo $volsJoined; ?></strong> / <?php echo $volsNeeded; ?></span>
                        <span><?php echo $percentJoined; ?>% Filled</span>
                    </div>
                    <div class="progress rounded-pill mb-3" style="height: 8px; background-color: #e9ecef;">
                        <div class="progress-bar rounded-pill" role="progressbar" style="width: <?php echo $percentJoined; ?>%; background-color: #B97A57;" aria-valuenow="<?php echo $percentJoined; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    
                    <span class="badge bg-light border rounded-pill px-3 py-2 small fw-semibold" style="color: #2F1F17 !important; background-color: #FFF9F1 !important; border-color: #B97A57 !important;">
                        <i class="bi bi-clock me-1"></i><?php echo $seatsLeft; ?> seats remaining
                    </span>
                </div>

                <div class="border-top pt-4">
                    <?php if (!is_user_logged_in()): ?>
                        <p class="small text-muted mb-3">Login as a volunteer to apply for this event.</p>
                        <a href="login.php?role=volunteer&redirect=event-details.php?id=<?php echo $eventId; ?>" class="btn btn-brand-success py-2 w-100 rounded-pill text-white fw-bold" style="background-color: #B97A57; border: none;">
                            Login & Join Event <i class="bi bi-box-arrow-in-right ms-1"></i>
                        </a>
                    <?php elseif ($isVolunteer): ?>
                        <?php if ($application): ?>
                            <?php if ($application['status'] === 'pending'): ?>
                                <button class="btn btn-warning py-2.5 w-100 rounded-pill fw-bold text-dark disabled" style="opacity: 0.8;">
                                    <i class="bi bi-hourglass-split me-1"></i> Application Pending
                                </button>
                            <?php elseif ($application['status'] === 'approved'): ?>
                                <button class="btn btn-success py-2.5 w-100 rounded-pill fw-bold text-white disabled">
                                    <i class="bi bi-check-circle me-1"></i> Application Approved
                                </button>
                                <p class="small text-success mt-2 mb-0"><i class="bi bi-info-circle me-1"></i>NGO will mark your attendance on event day.</p>
                            <?php elseif ($application['status'] === 'attended'): ?>
                                <button class="btn btn-primary py-2.5 w-100 rounded-pill fw-bold text-white disabled">
                                    <i class="bi bi-award-fill me-1"></i> Attended & Completed
                                </button>
                            <?php elseif ($application['status'] === 'rejected'): ?>
                                <button class="btn btn-danger py-2.5 w-100 rounded-pill fw-bold text-white disabled">
                                    <i class="bi bi-x-circle me-1"></i> Application Rejected
                                </button>
                            <?php endif; ?>
                        <?php elseif ($seatsLeft <= 0): ?>
                            <button class="btn btn-secondary py-2.5 w-100 rounded-pill fw-bold text-white disabled">
                                Event Full
                            </button>
                        <?php else: ?>
                            <form method="POST" action="event-details.php?id=<?php echo $eventId; ?>">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="action" value="join_event">
                                <button type="submit" class="btn btn-brand-success py-2.5 w-100 rounded-pill text-white fw-bold" style="background-color: #B97A57; border: none;">
                                    Apply Now <i class="bi bi-arrow-right-circle ms-1"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- NGO, Donor, Admin -->
                        <div class="alert alert-info py-2 px-3 rounded-3 small border-0 mb-0">
                            Logged in as a <strong><?php echo htmlspecialchars(get_user_role() ?: 'admin/ngo'); ?></strong>. Only Volunteers can participate.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- NGO profile overview card -->
            <div class="card border-0 shadow-sm rounded-4 p-4" style="background: var(--color-white);">
                <h5 class="fw-bold text-brand-navy mb-3" style="color: #4E3629;">Organized By</h5>
                
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="<?php echo htmlspecialchars($event['ngo_logo'] ?? 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=150&q=80'); ?>" 
                         alt="NGO Logo" class="rounded-3 border" style="width: 60px; height: 60px; object-fit: cover;">
                    <div>
                        <h6 class="fw-bold text-brand-navy mb-0"><?php echo htmlspecialchars($event['org_name']); ?></h6>
                        <span class="small text-muted"><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($event['ngo_city']); ?></span>
                    </div>
                </div>
                
                <p class="small text-muted mb-4"><?php echo htmlspecialchars(substr($event['ngo_desc'], 0, 120)) . '...'; ?></p>
                
                <a href="ngo-details.php?id=<?php echo $event['ngo_id']; ?>" class="btn btn-sm btn-outline-navy w-100 rounded-pill fw-semibold" style="border: 1px solid #4E3629; color: #4E3629;">
                    View NGO Profile
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
