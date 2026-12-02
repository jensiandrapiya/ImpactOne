<?php
/**
 * ImpactOne — Volunteer Leaderboard (volunteer/leaderboard.php)
 * Displays podium for top 3 volunteers and detailed rank listings.
 */
require_once __DIR__ . '/../config/app.php';
require_volunteer();

$userId = $_SESSION['user_id'];
$leaderboard = [];

try {
    // Refresh the cached display fields from the one server-side calculation before ranking.
    foreach ($pdo->query("SELECT user_id FROM volunteers") as $volunteer) {
        update_volunteer_impact_data($pdo, (int) $volunteer['user_id']);
    }
    $stmt = $pdo->query("SELECT u.id, u.name, u.avatar, v.impact_score, v.impact_level, COALESCE((SELECT SUM(a.hours_credited) FROM attendance a JOIN event_applications ea2 ON ea2.id = a.application_id WHERE ea2.volunteer_id = u.id AND ea2.status = 'attended' AND a.verified_by_ngo = 1), 0) AS total_hours, 
                                (SELECT COUNT(*) FROM event_applications WHERE volunteer_id = u.id AND status = 'attended') AS events_completed 
                         FROM users u
                         JOIN volunteers v ON u.id = v.user_id
                         WHERE u.role = 'volunteer'
                         ORDER BY v.impact_score DESC, v.total_hours DESC
                         LIMIT 15");
    $leaderboard = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to load leaderboard data: " . $e->getMessage());
}

$pageTitle = 'ImpactOne | Leaderboard';
include __DIR__ . '/../includes/dashboard-header.php';
?>

<!-- Top 3 Podium Section -->
<div class="row g-4 justify-content-center mb-5 mt-2 align-items-end">
    <!-- 2nd Place -->
    <?php if (isset($leaderboard[1])): ?>
        <div class="col-md-3 order-2 order-md-1">
            <div class="card-custom p-4 text-center border-0 shadow-sm" style="background: var(--color-white); border-top: 5px solid #6c757d  !important;">
                <div class="position-relative d-inline-block mb-3">
                    <div class="user-avatar mx-auto fs-3 fw-bold" style="width: 70px; height: 70px; background-color: #e2e8f0; color: #475569;">
                        <?php echo strtoupper(substr($leaderboard[1]['name'], 0, 1)); ?>
                    </div>
                    <span class="position-absolute bottom-0 end-0 bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 24px; height: 24px; font-size: 0.75rem; border: 2px solid white;">2</span>
                </div>
                <h6 class="fw-bold text-brand-navy mb-1 text-truncate"><?php echo htmlspecialchars($leaderboard[1]['name']); ?></h6>
                <p class="small text-muted mb-2"><?php echo $leaderboard[1]['events_completed']; ?> events | <?php echo htmlspecialchars($leaderboard[1]['impact_level']); ?></p>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1.5 fw-bold"><?php echo $leaderboard[1]['impact_score']; ?> Pts</span>
            </div>
        </div>
    <?php endif; ?>

    <!-- 1st Place (Center and larger) -->
    <?php if (isset($leaderboard[0])): ?>
        <div class="col-md-4 order-1 order-md-2 mb-3 mb-md-0">
            <div class="card-custom p-4 text-center border-0 shadow" style="background: var(--color-white); border-top: 6px solid var(--color-orange) !important; transform: scale(1.05);">
                <div class="position-relative d-inline-block mb-3">
                    <div class="user-avatar mx-auto fs-1 fw-bold text-white" style="width: 85px; height: 85px; background-color: var(--color-orange); box-shadow: 0 8px 24px rgba(188, 84, 52, 0.25);">
                        <?php echo strtoupper(substr($leaderboard[0]['name'], 0, 1)); ?>
                    </div>
                    <span class="position-absolute bottom-0 end-0 bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px; font-size: 0.85rem; border: 2px solid white;"><i class="bi bi-trophy-fill"></i></span>
                </div>
                <h5 class="fw-bold text-brand-navy mb-1 text-truncate"><?php echo htmlspecialchars($leaderboard[0]['name']); ?></h5>
                <p class="small text-muted mb-2"><?php echo $leaderboard[0]['events_completed']; ?> events | <?php echo htmlspecialchars($leaderboard[0]['impact_level']); ?></p>
                <span class="badge bg-warning-subtle text-warning rounded-pill px-4 py-2 fw-bold" style="color: #BC5434 !important;"><?php echo $leaderboard[0]['impact_score']; ?> Pts</span>
            </div>
        </div>
    <?php endif; ?>

    <!-- 3rd Place -->
    <?php if (isset($leaderboard[2])): ?>
        <div class="col-md-3 order-3">
            <div class="card-custom p-4 text-center border-0 shadow-sm" style="background: var(--color-white); border-top: 5px solid #cd7f32 !important;">
                <div class="position-relative d-inline-block mb-3">
                    <div class="user-avatar mx-auto fs-3 fw-bold" style="width: 70px; height: 70px; background-color: #f7e6d5; color: #c27d38;">
                        <?php echo strtoupper(substr($leaderboard[2]['name'], 0, 1)); ?>
                    </div>
                    <span class="position-absolute bottom-0 end-0 bg-danger text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 24px; height: 24px; font-size: 0.75rem; border: 2px solid white; background-color: #cd7f32 !important;">3</span>
                </div>
                <h6 class="fw-bold text-brand-navy mb-1 text-truncate"><?php echo htmlspecialchars($leaderboard[2]['name']); ?></h6>
                <p class="small text-muted mb-2"><?php echo $leaderboard[2]['events_completed']; ?> events | <?php echo htmlspecialchars($leaderboard[2]['impact_level']); ?></p>
                <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1.5 fw-bold" style="color: #cd7f32 !important;"><?php echo $leaderboard[2]['impact_score']; ?> Pts</span>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Complete Rank Listings -->
<div class="card-custom p-4 bg-white">
    <h5 class="fw-bold text-brand-navy mb-4"><i class="bi bi-list-ol text-brand-green me-2" style="color: #B97A57;"></i>Volunteer Leaderboard</h5>
    
    <?php if (count($leaderboard) === 0): ?>
        <div class="text-center py-4">
            <p class="text-muted mb-0 small">No active volunteer logs recorded yet.</p>
            <a href="available-events.php" class="btn btn-sm btn-primary mt-3">Join Your First Event</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead class="table-light text-muted small">
                    <tr>
                        <th class="border-0" style="width: 80px;">Rank</th>
                        <th class="border-0">Volunteer Name</th>
                        <th class="border-0">Level</th>
                        <th class="border-0">Events Completed</th>
                        <th class="border-0">Service Hours</th>
                        <th class="border-0 text-end">Impact Score</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php 
                    $rank = 1;
                    foreach ($leaderboard as $row): 
                        $isCurrentUser = ($row['id'] == $userId);
                    ?>
                        <tr class="<?php echo $isCurrentUser ? 'table-success-light fw-bold' : ''; ?>" style="<?php echo $isCurrentUser ? 'background-color: rgba(185, 122, 87, 0.05);' : ''; ?>">
                            <td>
                                <?php if ($rank === 1): ?>
                                    <span class="badge bg-warning text-dark rounded-circle p-1.5"><i class="bi bi-award-fill"></i></span>
                                <?php else: ?>
                                    <span class="ps-2 text-muted fw-semibold"><?php echo $rank; ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-avatar text-uppercase small fw-bold" style="width: 28px; height: 28px; font-size: 0.7rem;">
                                        <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                                    </div>
                                    <span><?php echo htmlspecialchars($row['name']); ?></span>
                                    <?php if ($isCurrentUser): ?>
                                        <span class="badge bg-brand-green text-white rounded-pill ms-1" style="background-color: #B97A57; font-size: 0.65rem;">You</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-brand-navy rounded-pill px-2.5 py-1 small fw-semibold" style="color: var(--color-navy) !important;"><?php echo htmlspecialchars($row['impact_level']); ?></span>
                            </td>
                            <td><?php echo $row['events_completed']; ?> Completed</td>
                            <td><?php echo $row['total_hours']; ?> Hrs</td>
                            <td class="text-end fw-bold text-brand-orange" style="color: #BC5434 !important;"><?php echo $row['impact_score']; ?> pts</td>
                        </tr>
                    <?php 
                    $rank++;
                    endforeach; 
                    ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
