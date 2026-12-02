<?php
/**
 * ImpactOne — Service Hours History (volunteer/service-hours.php)
 * Lists hours credited, completed drives, and interactive dashboard stats.
 */
require_once __DIR__ . '/../config/app.php';
require_volunteer();

$userId = $_SESSION['user_id'];
$completedEvents = [];
$totalHours = 0;

try {
    // Fetch attended events
    $stmt = $pdo->prepare("SELECT ea.created_at AS completion_date, a.hours_credited, e.*, n.org_name 
                          FROM event_applications ea
                          JOIN events e ON ea.event_id = e.id
                          JOIN ngos n ON e.ngo_id = n.id
                          JOIN attendance a ON a.application_id = ea.id
                          WHERE ea.volunteer_id = ? AND ea.status = 'attended'
                          ORDER BY e.event_date DESC");
    $stmt->execute([$userId]);
    $completedEvents = $stmt->fetchAll();
    
    $hoursStmt = $pdo->prepare("SELECT COALESCE(SUM(a.hours_credited), 0) FROM attendance a JOIN event_applications ea ON ea.id = a.application_id WHERE ea.volunteer_id = ? AND ea.status = 'attended'");
    $hoursStmt->execute([$userId]);
    $totalHours = (float) $hoursStmt->fetchColumn();
} catch (Exception $e) {
    error_log("Failed to load service hours: " . $e->getMessage());
}

$pageTitle = 'ImpactOne | Service Hours';
include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="row g-4 mb-4">
    <!-- Big Stats Summary -->
    <div class="col-md-6 col-lg-4">
        <div class="card-custom stat-card p-4">
            <div>
                <span class="text-muted small fw-semibold d-block mb-1">Total Service Credited</span>
                <h2 class="fw-bold text-brand-navy mb-0"><?php echo $totalHours; ?> Hours</h2>
                <span class="small text-muted mt-2 d-block">Verified by partner NGOs</span>
            </div>
            <div class="stat-icon fs-3" style="background-color: var(--color-green-soft); color: var(--color-green); width: 60px; height: 60px;">
                <i class="bi bi-clock-history"></i>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 col-lg-4">
        <div class="card-custom stat-card p-4">
            <div>
                <span class="text-muted small fw-semibold d-block mb-1">Events Completed</span>
                <h2 class="fw-bold text-brand-navy mb-0"><?php echo count($completedEvents); ?> Events</h2>
                <span class="small text-muted mt-2 d-block">Completed successfully</span>
            </div>
            <div class="stat-icon fs-3" style="background-color: var(--color-navy-soft); color: var(--color-navy); width: 60px; height: 60px;">
                <i class="bi bi-calendar2-check"></i>
            </div>
        </div>
    </div>
</div>

<!-- History Log Table -->
<div class="card-custom p-4 bg-white">
    <h5 class="fw-bold text-brand-navy mb-4"><i class="bi bi-list-stars text-brand-green me-2" style="color: #B97A57;"></i>Completed Service Log</h5>
    
    <?php if (count($completedEvents) === 0): ?>
        <div class="text-center py-5">
            <i class="bi bi-hourglass fs-1 text-muted mb-2"></i>
            <h6 class="text-muted fw-semibold">No Service Hours Credited Yet</h6>
            <p class="text-muted small">Your hours will show up here as soon as NGOs verify your attendance at events.</p>
            <a href="available-events.php" class="btn btn-sm btn-primary mt-2">Browse Available Events</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead class="table-light text-muted small">
                    <tr>
                        <th class="border-0">Date Completed</th>
                        <th class="border-0">Event Title</th>
                        <th class="border-0">NGO Organizer</th>
                        <th class="border-0">Location</th>
                        <th class="border-0 text-end">Hours Credited</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php foreach ($completedEvents as $evt): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($evt['event_date'])); ?></td>
                            <td class="fw-semibold text-brand-navy"><?php echo htmlspecialchars($evt['title']); ?></td>
                            <td><?php echo htmlspecialchars($evt['org_name']); ?></td>
                            <td><i class="bi bi-geo-alt text-muted me-1"></i><?php echo htmlspecialchars($evt['location']); ?></td>
                            <td class="text-end fw-bold text-brand-green" style="color: #B97A57;">+<?php echo number_format((float) $evt['hours_credited'], 2); ?> hrs</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
