<?php
/**
 * ImpactOne — Admin Volunteer Details
 * Platform-wide volunteer profile and contribution overview.
 */
require_once __DIR__ . '/../config/app.php';
require_admin();

$search = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT u.id, u.name, u.email, u.status, u.created_at, v.phone, v.city, v.skills, v.interests,
               COALESCE((SELECT COUNT(*) FROM event_applications ea WHERE ea.volunteer_id = u.id), 0) AS applications_count,
               COALESCE((SELECT COUNT(*) FROM event_applications ea WHERE ea.volunteer_id = u.id AND ea.status = 'attended'), 0) AS completed_count,
               COALESCE((SELECT SUM(a.hours_credited) FROM attendance a JOIN event_applications ea ON ea.id = a.application_id WHERE ea.volunteer_id = u.id), 0) AS service_hours,
               COALESCE((SELECT COUNT(*) FROM certificates c WHERE c.volunteer_id = u.id), 0) AS certificates_count
        FROM users u
        LEFT JOIN volunteers v ON v.user_id = u.id
        WHERE u.role = 'volunteer'";

if ($search !== '') {
    $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR v.city LIKE ?)';
    $term = '%' . $search . '%';
    $params = [$term, $term, $term];
}
$sql .= ' ORDER BY service_hours DESC, u.created_at DESC';

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $volunteers = $stmt->fetchAll();
} catch (Exception $e) {
    error_log('Unable to load admin volunteer details: ' . $e->getMessage());
    $volunteers = [];
}

$pageTitle = 'ImpactOne | Volunteer Details';
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-0">Volunteer Details</h2>
            <p class="text-muted small mb-0">Review volunteer profiles, engagement, service hours, and certificates.</p>
        </div>
        <a href="user-management.php?role=volunteer" class="btn btn-outline-primary btn-sm"><i class="bi bi-gear me-1"></i>Manage Volunteer Accounts</a>
    </div>

    <div class="card-custom p-3 mb-4">
        <form method="get" class="row g-2">
            <div class="col-md-8">
                <input type="search" name="q" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by volunteer name, email, or city">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Search</button>
                <?php if ($search !== ''): ?><a href="volunteer-details.php" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card-custom">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Volunteer</th>
                        <th>Contact / City</th>
                        <th>Skills & Interests</th>
                        <th class="text-center">Applications</th>
                        <th class="text-center">Completed</th>
                        <th class="text-center">Service Hours</th>
                        <th class="text-center">Certificates</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($volunteers)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-people fs-3 d-block mb-2"></i>No volunteer records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($volunteers as $volunteer): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="user-avatar" style="width:36px;height:36px;"><?php echo htmlspecialchars(strtoupper(substr($volunteer['name'], 0, 1))); ?></div>
                                        <div><div class="fw-semibold"><?php echo htmlspecialchars($volunteer['name']); ?></div><small class="text-muted">Joined <?php echo date('M d, Y', strtotime($volunteer['created_at'])); ?></small></div>
                                    </div>
                                </td>
                                <td><div><?php echo htmlspecialchars($volunteer['email']); ?></div><small class="text-muted"><?php echo htmlspecialchars($volunteer['phone'] ?: 'No phone'); ?><?php echo $volunteer['city'] ? ' · ' . htmlspecialchars($volunteer['city']) : ''; ?></small></td>
                                <td><small><?php echo htmlspecialchars($volunteer['skills'] ?: 'No skills added'); ?></small><br><small class="text-muted"><?php echo htmlspecialchars($volunteer['interests'] ?: 'No interests added'); ?></small></td>
                                <td class="text-center"><?php echo (int) $volunteer['applications_count']; ?></td>
                                <td class="text-center"><?php echo (int) $volunteer['completed_count']; ?></td>
                                <td class="text-center fw-bold text-success"><?php echo number_format((float) $volunteer['service_hours']); ?> hrs</td>
                                <td class="text-center"><?php echo (int) $volunteer['certificates_count']; ?></td>
                                <td><span class="badge bg-<?php echo $volunteer['status'] === 'active' ? 'success' : 'danger'; ?>"><?php echo ucfirst(htmlspecialchars($volunteer['status'])); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
