<?php
/**
 * Admin Dashboard - Impact Command Center
 */
require_once __DIR__ . '/../config/app.php';
require_admin();

$pageTitle = 'ImpactOne | Admin Dashboard';

// Fetch global stats
$totalNGOs = $pdo->query("SELECT COUNT(*) FROM ngos")->fetchColumn();
$pendingNGOs = $pdo->query("SELECT COUNT(*) FROM ngos WHERE verification_status = 'pending'")->fetchColumn();
$totalVolunteers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'volunteer'")->fetchColumn();
$totalDonors = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'donor'")->fetchColumn();
$totalEvents = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$totalCampaigns = $pdo->query("SELECT COUNT(*) FROM campaigns")->fetchColumn();
$totalDonations = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status = 'approved'")->fetchColumn();
$totalHours = $pdo->query("SELECT COALESCE(SUM(hours_credited), 0) FROM attendance")->fetchColumn();

// Fetch recent pending NGOs
$stmt = $pdo->query("SELECT * FROM ngos WHERE verification_status = 'pending' ORDER BY created_at DESC LIMIT 5");
$pendingNGOList = $stmt->fetchAll();

// Fetch recent activity logs
$stmt = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 8");
$recentLogs = $stmt->fetchAll();

include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="row g-4 mb-4">
    <!-- Stat Cards -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-custom stat-card">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Total NGOs</div>
                <div class="h3 mb-0 fw-bold text-brand-navy mt-1"><?php echo number_format($totalNGOs); ?></div>
                <div class="badge bg-warning text-dark mt-2"><?php echo $pendingNGOs; ?> Pending Approval</div>
            </div>
            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                <i class="bi bi-building"></i>
            </div>
        </div>
    </div>
    
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-custom stat-card">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Total Volunteers</div>
                <div class="h3 mb-0 fw-bold text-brand-navy mt-1"><?php echo number_format($totalVolunteers); ?></div>
                <div class="text-success small mt-2"><i class="bi bi-clock-fill"></i> <?php echo number_format($totalHours); ?> Hours Served</div>
            </div>
            <div class="stat-icon bg-success bg-opacity-10 text-success">
                <i class="bi bi-people-fill"></i>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-custom stat-card">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Total Donated</div>
                <div class="h3 mb-0 fw-bold text-brand-navy mt-1">₹<?php echo number_format($totalDonations, 2); ?></div>
                <div class="text-muted small mt-2"><?php echo $totalDonors; ?> Active Donors</div>
            </div>
            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                <i class="bi bi-heart-fill"></i>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-custom stat-card">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Active Events & Campaigns</div>
                <div class="h3 mb-0 fw-bold text-brand-navy mt-1"><?php echo ($totalEvents + $totalCampaigns); ?></div>
                <div class="text-primary small mt-2"><?php echo $totalEvents; ?> Events | <?php echo $totalCampaigns; ?> Campaigns</div>
            </div>
            <div class="stat-icon bg-info bg-opacity-10 text-info">
                <i class="bi bi-calendar-event"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Pending NGO Approvals Queue -->
    <div class="col-12 col-lg-7">
        <div class="card-custom p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0 text-brand-navy"><i class="bi bi-shield-exclamation me-2 text-warning"></i> Pending NGO Verification Queue</h5>
                <a href="<?php echo BASE_URL; ?>/admin/ngo-verification.php" class="btn btn-sm btn-outline-navy rounded-pill">View All Queue</a>
            </div>
            
            <?php if (empty($pendingNGOList)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
                    All submitted NGO verification requests have been processed!
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>NGO Name</th>
                                <th>Registration No</th>
                                <th>City</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingNGOList as $ngo): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($ngo['org_name']); ?></div>
                                        <div class="small text-muted"><?php echo htmlspecialchars($ngo['email']); ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-dark font-monospace"><?php echo htmlspecialchars($ngo['reg_number']); ?></span></td>
                                    <td><?php echo htmlspecialchars($ngo['city']); ?></td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>/admin/ngo-verification.php?id=<?php echo $ngo['id']; ?>" class="btn btn-sm btn-brand-success rounded-pill">Review Docs</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- System Quick Actions & Logs -->
    <div class="col-12 col-lg-5">
        <div class="card-custom p-4 mb-4">
            <h5 class="fw-bold mb-3 text-brand-navy"><i class="bi bi-lightning-charge me-2 text-warning"></i> Admin Quick Actions</h5>
            <div class="d-grid gap-2">
                <a href="<?php echo BASE_URL; ?>/admin/user-management.php" class="btn btn-outline-navy text-start py-2 rounded-3">
                    <i class="bi bi-person-plus me-2 text-primary"></i> Manage Platform Users & Roles
                </a>
                <a href="<?php echo BASE_URL; ?>/admin/notifications.php" class="btn btn-outline-navy text-start py-2 rounded-3">
                    <i class="bi bi-broadcast me-2 text-success"></i> Broadcast System Notification
                </a>
                <a href="<?php echo BASE_URL; ?>/admin/donation-reports.php" class="btn btn-outline-navy text-start py-2 rounded-3">
                    <i class="bi bi-file-earmark-arrow-down me-2 text-warning"></i> Export System Audit & Financial Report
                </a>
            </div>
        </div>

        <div class="card-custom p-4">
            <h5 class="fw-bold mb-3 text-brand-navy"><i class="bi bi-journal-text me-2 text-primary"></i> Audit Activity Logs</h5>
            <div class="small text-muted">
                <?php if (empty($recentLogs)): ?>
                    <p class="mb-0">No recent system activity logged.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($recentLogs as $log): ?>
                            <li class="border-bottom py-2">
                                <div class="d-flex justify-content-between">
                                    <strong class="text-dark"><?php echo htmlspecialchars($log['action']); ?></strong>
                                    <span class="text-muted" style="font-size: 0.75rem;"><?php echo date('M d, H:i', strtotime($log['created_at'])); ?></span>
                                </div>
                                <div class="text-truncate"><?php echo htmlspecialchars($log['details'] ?? 'System action performed'); ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
