<?php
/**
 * ImpactOne — NGO Manage Events
 * Edit/delete events and view registrations
 */
require_once __DIR__ . '/../config/app.php';
require_ngo();

$ngoId = $_SESSION['ngo_id'];

// Handle event deletion
if (isset($_GET['delete']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    try {
        $eventId = intval($_GET['delete']);
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ? AND ngo_id = ?");
        $stmt->execute([$eventId, $ngoId]);
        log_activity($pdo, $ngoId, 'ngo', 'Event Deleted', "Deleted event ID: $eventId");
        set_flash_message('success', 'Event deleted successfully');
        header('Location: manage-events.php');
        exit;
    } catch (Exception $e) {
        error_log("Event deletion error: " . $e->getMessage());
        set_flash_message('error', 'Failed to delete event');
    }
}

// Fetch all events
try {
    $stmt = $pdo->prepare("
        SELECT e.*, 
               (SELECT COUNT(*) FROM event_applications WHERE event_id = e.id) as applications_count,
               (SELECT COUNT(*) FROM event_applications WHERE event_id = e.id AND status = 'approved') as approved_count
        FROM events e 
        WHERE e.ngo_id = ? 
        ORDER BY e.event_date DESC
    ");
    $stmt->execute([$ngoId]);
    $events = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Error fetching events: " . $e->getMessage());
    $events = [];
}

$pageTitle = 'ImpactOne | Manage Events';
$pageStyles = <<<'CSS'
    .event-card {
        transition: transform 0.2s ease;
    }
    .event-card:hover {
        transform: translateY(-2px);
    }
CSS;
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-0">Manage Events</h2>
            <p class="text-muted mb-0 small">View and manage your organization's events</p>
        </div>
        <a href="create-event.php" class="btn btn-primary">
            <i class="bi bi-calendar-plus me-2"></i>Create Event
        </a>
    </div>
    
    <?php if (empty($events)): ?>
        <div class="card-custom p-5 text-center">
            <i class="bi bi-calendar-x fs-1 text-muted mb-3"></i>
            <h5 class="fw-bold mb-2">No Events Yet</h5>
            <p class="text-muted mb-4">Create your first event to start engaging volunteers</p>
            <a href="create-event.php" class="btn btn-primary">Create Event</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($events as $event): ?>
                <div class="col-lg-6 col-xl-4">
                    <div class="card-custom event-card h-100">
                        <?php if ($event['image']): ?>
                            <img src="<?php echo htmlspecialchars(upload_url($event['image']), ENT_QUOTES, 'UTF-8'); ?>" 
                                 alt="<?php echo htmlspecialchars($event['title']); ?>" 
                                 class="card-img-top" style="height: 180px; object-fit: cover;">
                        <?php endif; ?>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($event['title']); ?></h6>
                                <?php
                                $statusClass = match($event['status']) {
                                    'approved' => 'bg-success',
                                    'pending' => 'bg-warning',
                                    'rejected' => 'bg-danger',
                                    'completed' => 'bg-info',
                                    default => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($event['status']); ?></span>
                            </div>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-calendar3 me-1"></i><?php echo date('M d, Y g:i A', strtotime($event['event_date'])); ?>
                            </p>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-geo-alt-fill me-1"></i><?php echo htmlspecialchars($event['location']); ?>
                            </p>
                            <div class="d-flex justify-content-between text-muted small mb-3">
                                <span><i class="bi bi-people-fill me-1"></i><?php echo $event['approved_count']; ?> / <?php echo $event['vols_needed']; ?> joined</span>
                                <span><i class="bi bi-person-check me-1"></i><?php echo $event['applications_count']; ?> applied</span>
                            </div>
                            <div class="progress mb-3" style="height: 6px;">
                                <?php $percent = ($event['vols_needed'] > 0) ? ($event['approved_count'] / $event['vols_needed']) * 100 : 0; ?>
                                <div class="progress-bar bg-success" style="width: <?php echo min($percent, 100); ?>%"></div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="manage-volunteers.php?event_id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
                                    <i class="bi bi-people me-1"></i>Volunteers
                                </a>
                                <a href="create-event.php?edit=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="manage-events.php?delete=<?php echo (int) $event['id']; ?>&amp;csrf_token=<?php echo urlencode(generate_csrf_token()); ?>" 
                                   class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Are you sure you want to delete this event?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
