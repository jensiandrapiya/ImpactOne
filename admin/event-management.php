<?php
/**
 * Admin Event Management Page
 * Approve, reject, delete or feature platform events across all NGOs.
 */
require_once __DIR__ . '/../config/app.php';
require_admin();

$pageTitle = 'ImpactOne | Event Moderation';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $eventId = intval($_POST['event_id']);
        
        if ($_POST['action'] === 'update_status') {
            $status = $_POST['status'];
            $stmt = $pdo->prepare("UPDATE events SET status = ? WHERE id = ?");
            $stmt->execute([$status, $eventId]);
            set_flash_message('success', "Event status updated to {$status}.");
        } elseif ($_POST['action'] === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
            $stmt->execute([$eventId]);
            set_flash_message('success', "Event deleted successfully.");
        }
        header("Location: " . BASE_URL . "/admin/event-management.php");
        exit();
    }
}

// Fetch events
$stmt = $pdo->query("
    SELECT e.*, n.org_name 
    FROM events e 
    JOIN ngos n ON e.ngo_id = n.id 
    ORDER BY e.created_at DESC
");
$events = $stmt->fetchAll();

include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="card-custom p-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-brand-navy">Platform Event Moderation</h4>
            <p class="text-muted small mb-0">Monitor and approve volunteer events created by partner NGOs.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Event Title</th>
                    <th>NGO</th>
                    <th>City & Date</th>
                    <th>Volunteers</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No events listed on platform.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($events as $e): ?>
                        <tr>
                            <td>
                                <strong class="d-block text-dark"><?php echo htmlspecialchars($e['title']); ?></strong>
                                <span class="badge bg-light text-dark"><?php echo htmlspecialchars($e['category']); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($e['org_name']); ?></td>
                            <td>
                                <div class="small fw-semibold"><?php echo htmlspecialchars($e['city']); ?></div>
                                <div class="small text-muted"><?php echo date('M d, Y H:i', strtotime($e['event_date'])); ?></div>
                            </td>
                            <td>
                                <span class="fw-bold text-success"><?php echo $e['vols_joined']; ?></span> / <?php echo $e['vols_needed']; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $e['status'] === 'approved' ? 'success' : ($e['status'] === 'rejected' ? 'danger' : 'warning text-dark'); ?>">
                                    <?php echo ucfirst($e['status']); ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="" class="d-inline">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="event_id" value="<?php echo $e['id']; ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <?php if ($e['status'] !== 'approved'): ?>
                                        <button type="submit" name="status" value="approved" class="btn btn-sm btn-outline-success rounded-pill">Approve</button>
                                    <?php endif; ?>
                                    <?php if ($e['status'] !== 'rejected'): ?>
                                        <button type="submit" name="status" value="rejected" class="btn btn-sm btn-outline-warning rounded-pill">Reject</button>
                                    <?php endif; ?>
                                </form>
                                <form method="POST" action="" class="d-inline" onsubmit="return confirm('Delete event?');">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="event_id" value="<?php echo $e['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
