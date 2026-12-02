<?php
/**
 * ImpactOne — Joined Events (volunteer/joined-events.php)
 * Lists all registered events with real-time status tracking.
 */
require_once __DIR__ . '/../config/app.php';
require_volunteer();

$userId = $_SESSION['user_id'];

// Fetch joined events list
$registrations = [];
try {
    $stmt = $pdo->prepare("SELECT ea.status AS app_status, ea.created_at AS applied_date, e.*, n.org_name 
                          FROM event_applications ea
                          JOIN events e ON ea.event_id = e.id
                          JOIN ngos n ON e.ngo_id = n.id
                          WHERE ea.volunteer_id = ?
                          ORDER BY e.event_date DESC");
    $stmt->execute([$userId]);
    $registrations = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to load joined events: " . $e->getMessage());
}

$pageTitle = 'ImpactOne | Joined Events';
include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="card-custom p-4 bg-white">
    <h5 class="fw-bold text-brand-navy mb-4"><i class="bi bi-calendar2-heart text-brand-green me-2" style="color: #B97A57;"></i>My Event Applications</h5>
    
    <?php if (count($registrations) === 0): ?>
        <div class="text-center py-5">
            <i class="bi bi-calendar-minus fs-1 text-muted mb-2"></i>
            <h6 class="text-muted fw-semibold">No Applications Found</h6>
            <p class="text-muted small mb-3">You haven't applied to any community service events yet.</p>
            <a href="available-events.php" class="btn btn-sm btn-brand-success text-white rounded-pill px-4" style="background-color: #B97A57; border: none;">Browse Available Events</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light text-muted small">
                    <tr>
                        <th class="border-0">Event Title</th>
                        <th class="border-0">NGO Organizer</th>
                        <th class="border-0">Event Date</th>
                        <th class="border-0">Status</th>
                        <th class="border-0">Applied On</th>
                        <th class="border-0 text-end">Action</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php foreach ($registrations as $reg): ?>
                        <tr>
                            <td class="fw-semibold text-brand-navy"><?php echo htmlspecialchars($reg['title']); ?></td>
                            <td><?php echo htmlspecialchars($reg['org_name']); ?></td>
                            <td><?php echo date('M d, Y @ h:i A', strtotime($reg['event_date'])); ?></td>
                            <td>
                                <?php if ($reg['app_status'] === 'pending'): ?>
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2.5 py-1">Pending Review</span>
                                <?php elseif ($reg['app_status'] === 'approved'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1">Approved</span>
                                <?php elseif ($reg['app_status'] === 'attended'): ?>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1">Attended</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1">Rejected</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted"><?php echo date('M d, Y', strtotime($reg['applied_date'])); ?></td>
                            <td class="text-end">
                                <a href="../event-details.php?id=<?php echo $reg['id']; ?>" class="btn btn-sm btn-outline-navy rounded-pill px-3" style="border: 1px solid #4E3629; color: #4E3629; font-size: 0.75rem;">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
