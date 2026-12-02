<?php
/**
 * ImpactOne — NGO Manage Volunteers
 * Approve volunteers, attendance and completion status
 */
require_once __DIR__ . '/../config/app.php';
require_ngo();

$ngoId = $_SESSION['ngo_id'];
$eventId = isset($_GET['event_id']) ? intval($_GET['event_id']) : null;

// Handle volunteer status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        set_flash_message('error', 'Invalid security token');
    } else {
        try {
            $applicationId = intval($_POST['application_id']);
            $action = $_POST['action'];
            
            $stmt = $pdo->prepare("SELECT * FROM event_applications WHERE id = ?");
            $stmt->execute([$applicationId]);
            $application = $stmt->fetch();
            
            if (!$application) {
                set_flash_message('error', 'Application not found');
            } else {
                // Verify this application belongs to NGO's event
                $eventCheck = $pdo->prepare("SELECT * FROM events WHERE id = ? AND ngo_id = ?");
                $eventCheck->execute([$application['event_id'], $ngoId]);
                $event = $eventCheck->fetch();
                if (!$event) {
                    set_flash_message('error', 'Unauthorized access');
                } else {
                    switch ($action) {
                        case 'approve':
                            if ($application['status'] !== 'pending') { throw new RuntimeException('Only pending applications can be approved.'); }
                            $pdo->prepare("UPDATE event_applications SET status = 'approved' WHERE id = ? AND status = 'pending'")->execute([$applicationId]);
                            $pdo->prepare("UPDATE events SET vols_joined = vols_joined + 1 WHERE id = ?")->execute([$application['event_id']]);
                            notify_user($pdo, (int) $application['volunteer_id'], 'user', 'Event application approved', 'Your application for ' . $event['title'] . ' was approved.');
                            log_activity($pdo, $ngoId, 'ngo', 'Volunteer Approved', "Approved application ID: $applicationId");
                            set_flash_message('success', 'Volunteer approved');
                            break;
                        case 'reject':
                            if ($application['status'] !== 'pending') { throw new RuntimeException('Only pending applications can be rejected.'); }
                            $pdo->prepare("UPDATE event_applications SET status = 'rejected' WHERE id = ? AND status = 'pending'")->execute([$applicationId]);
                            notify_user($pdo, (int) $application['volunteer_id'], 'user', 'Event application rejected', 'Your application for ' . $event['title'] . ' was not approved.');
                            log_activity($pdo, $ngoId, 'ngo', 'Volunteer Rejected', "Rejected application ID: $applicationId");
                            set_flash_message('success', 'Volunteer rejected');
                            break;

                        case 'attended':
                            if ($application['status'] !== 'approved') {
                                set_flash_message('error', 'Only approved volunteers can be marked as attended.');
                                break;
                            }

                            $hours = (int) ($event['hours_granted'] ?: 4);
                            // Add the attendance only once, so repeated clicks cannot
                            // create duplicate hours or certificates.
                            $attendance = $pdo->prepare("INSERT IGNORE INTO attendance (application_id, hours_credited, verified_by_ngo) VALUES (?, ?, 1)");
                            $attendance->execute([$applicationId, $hours]);
                            if ($attendance->rowCount() === 1) {
                                $pdo->prepare("UPDATE volunteers SET total_hours = total_hours + ? WHERE user_id = ?")->execute([$hours, $application['volunteer_id']]);
                            }
                            $pdo->prepare("UPDATE event_applications SET status = 'attended' WHERE id = ?")->execute([$applicationId]);

                            // Attendance confirmation automatically unlocks the volunteer certificate.
                            issue_verified_certificate($pdo, (int) $application['volunteer_id'], (int) $application['event_id'], $hours);
                            $notification = $pdo->prepare("INSERT INTO notifications (recipient_id, recipient_type, title, message) VALUES (?, 'user', ?, ?)");
                            $notification->execute([$application['volunteer_id'], 'Certificate Available', 'Your attendance for ' . $event['title'] . ' has been confirmed. Your service certificate is now available.']);
                            if ($attendance->rowCount() === 1) notify_user($pdo, (int) $application['volunteer_id'], 'user', 'Service hours updated', $hours . ' verified service hours were added for ' . $event['title'] . '.');
                            
                            // Check and unlock achievements & update volunteer impact data
                            check_and_unlock_achievements($pdo, $application['volunteer_id']);
                            update_volunteer_impact_data($pdo, $application['volunteer_id']);

                            log_activity($pdo, $ngoId, 'ngo', 'Attendance Marked', "Marked attendance for application ID: $applicationId");
                            set_flash_message('success', 'Attendance marked and certificate issued to the volunteer.');
                            break;
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Volunteer management error: " . $e->getMessage());
            set_flash_message('error', 'Failed to update volunteer status');
        }
        header('Location: manage-volunteers.php' . ($eventId ? "?event_id=$eventId" : ''));
        exit;
    }
}

// Fetch applications based on filter
try {
    if ($eventId) {
        $stmt = $pdo->prepare("
            SELECT ea.*, u.name as volunteer_name, u.email as volunteer_email, e.title as event_title
            FROM event_applications ea
            JOIN users u ON ea.volunteer_id = u.id
            JOIN events e ON ea.event_id = e.id
            WHERE ea.event_id = ? AND e.ngo_id = ?
            ORDER BY ea.created_at DESC
        ");
        $stmt->execute([$eventId, $ngoId]);
    } else {
        $stmt = $pdo->prepare("
            SELECT ea.*, u.name as volunteer_name, u.email as volunteer_email, e.title as event_title
            FROM event_applications ea
            JOIN users u ON ea.volunteer_id = u.id
            JOIN events e ON ea.event_id = e.id
            WHERE e.ngo_id = ?
            ORDER BY ea.created_at DESC
        ");
        $stmt->execute([$ngoId]);
    }
    $applications = $stmt->fetchAll();
    
    // Fetch events for filter dropdown
    $eventsStmt = $pdo->prepare("SELECT id, title FROM events WHERE ngo_id = ? ORDER BY event_date DESC");
    $eventsStmt->execute([$ngoId]);
    $events = $eventsStmt->fetchAll();
} catch (Exception $e) {
    error_log("Error fetching applications: " . $e->getMessage());
    $applications = [];
    $events = [];
}

$pageTitle = 'ImpactOne | Manage Volunteers';
$pageStyles = <<<'CSS'
    .status-badge {
        font-size: 0.85rem;
        padding: 0.35rem 0.75rem;
    }
CSS;
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-0">Manage Volunteers</h2>
            <p class="text-muted mb-0 small">Approve volunteers, then confirm attendance to record hours and create their certificate.</p>
        </div>
        <div class="d-flex gap-2">
            <select class="form-select form-select-sm" style="width: 200px;" onchange="location.href='?event_id='+this.value">
                <option value="">All Events</option>
                <?php foreach ($events as $evt): ?>
                    <option value="<?php echo $evt['id']; ?>" <?php echo $eventId == $evt['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($evt['title']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <?php if (empty($applications)): ?>
        <div class="card-custom p-5 text-center">
            <i class="bi bi-people fs-1 text-muted mb-3"></i>
            <h5 class="fw-bold mb-2">No Volunteer Applications</h5>
            <p class="text-muted mb-4">Volunteers will appear here when they apply to your events</p>
            <a href="manage-events.php" class="btn btn-primary">View Events</a>
        </div>
    <?php else: ?>
        <div class="card-custom">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Volunteer</th>
                            <th>Event</th>
                            <th>Applied Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td>
                                    <div class="fw-medium"><?php echo htmlspecialchars($app['volunteer_name']); ?></div>
                                    <div class="text-muted small"><?php echo htmlspecialchars($app['volunteer_email']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($app['event_title']); ?></td>
                                <td class="text-muted small"><?php echo date('M d, Y', strtotime($app['created_at'])); ?></td>
                                <td>
                                    <?php
                                    $statusClass = match($app['status']) {
                                        'pending' => 'bg-warning',
                                        'approved' => 'bg-success',
                                        'rejected' => 'bg-danger',
                                        'attended' => 'bg-info',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge status-badge <?php echo $statusClass; ?>">
                                        <?php echo ucfirst($app['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($app['status'] === 'pending'): ?>
                                        <form method="POST" class="d-inline">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Reject" onclick="return confirm('Reject this volunteer?')">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    <?php elseif ($app['status'] === 'approved'): ?>
                                        <form method="POST" class="d-inline">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                            <input type="hidden" name="action" value="attended">
                                            <button type="submit" class="btn btn-sm btn-info" title="Confirm attendance and create certificate">
                                                <i class="bi bi-check-circle me-1"></i> Confirm Attendance
                                            </button>
                                        </form>
                                    <?php elseif ($app['status'] === 'attended'): ?>
                                        <span class="text-success small"><i class="bi bi-check-circle-fill"></i> Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
