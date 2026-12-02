<?php
/**
 * Admin System Analytics & Insights Page
 * Visual analytics charts using Chart.js
 */
require_once __DIR__ . '/../config/app.php';
require_admin();

$pageTitle = 'ImpactOne | System Analytics';

// Fetch metrics for Chart.js
$ngoCount = $pdo->query("SELECT COUNT(*) FROM ngos WHERE verification_status = 'verified'")->fetchColumn();
$volCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'volunteer'")->fetchColumn();
$donorCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'donor'")->fetchColumn();
$completedEvents = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'completed'")->fetchColumn();
$serviceHours = $pdo->query("SELECT COALESCE(SUM(a.hours_credited), 0) FROM attendance a JOIN event_applications ea ON ea.id = a.application_id WHERE ea.status = 'attended' AND a.verified_by_ngo = 1")->fetchColumn();
$approvedDonations = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status = 'approved' AND donation_type = 'money'")->fetchColumn();
$activeCampaigns = $pdo->query("SELECT COUNT(*) FROM campaigns WHERE status = 'active'")->fetchColumn();
$monthly = $pdo->query("SELECT DATE_FORMAT(created_at, '%b %Y') label, DATE_FORMAT(created_at, '%Y-%m') month_key, COALESCE(SUM(CASE WHEN status = 'approved' AND donation_type = 'money' THEN amount ELSE 0 END), 0) donations FROM donations GROUP BY month_key, label ORDER BY month_key DESC LIMIT 12")->fetchAll(); $monthly = array_reverse($monthly);
$hoursMonthly = $pdo->query("SELECT DATE_FORMAT(e.event_date, '%b %Y') label, DATE_FORMAT(e.event_date, '%Y-%m') month_key, COALESCE(SUM(a.hours_credited), 0) hours FROM attendance a JOIN event_applications ea ON ea.id = a.application_id JOIN events e ON e.id = ea.event_id WHERE ea.status = 'attended' AND a.verified_by_ngo = 1 GROUP BY month_key, label ORDER BY month_key DESC LIMIT 12")->fetchAll(); $hoursMonthly = array_reverse($hoursMonthly);

// Category-wise event distribution
$stmtCat = $pdo->query("SELECT category, COUNT(*) as total FROM events GROUP BY category");
$catLabels = [];
$catCounts = [];
while ($row = $stmtCat->fetch()) {
    $catLabels[] = $row['category'];
    $catCounts[] = (int)$row['total'];
}

include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="mb-4"><h2 class="h4 fw-bold mb-1">Impact &amp; Transparency</h2><p class="text-muted small mb-0">Database-backed platform activity; no sample statistics.</p></div>
<div class="row g-3 mb-4"><div class="col-6 col-lg-3"><div class="card-custom p-3"><small class="text-muted">Volunteers</small><div class="fs-4 fw-bold"><?php echo $volCount; ?></div></div></div><div class="col-6 col-lg-3"><div class="card-custom p-3"><small class="text-muted">Verified NGOs</small><div class="fs-4 fw-bold"><?php echo $ngoCount; ?></div></div></div><div class="col-6 col-lg-3"><div class="card-custom p-3"><small class="text-muted">Completed Events</small><div class="fs-4 fw-bold"><?php echo $completedEvents; ?></div></div></div><div class="col-6 col-lg-3"><div class="card-custom p-3"><small class="text-muted">Service Hours</small><div class="fs-4 fw-bold"><?php echo $serviceHours; ?></div></div></div><div class="col-6 col-lg-3"><div class="card-custom p-3"><small class="text-muted">Approved Donations</small><div class="fs-4 fw-bold">₹<?php echo number_format($approvedDonations); ?></div></div></div><div class="col-6 col-lg-3"><div class="card-custom p-3"><small class="text-muted">Active Campaigns</small><div class="fs-4 fw-bold"><?php echo $activeCampaigns; ?></div></div></div></div>

<div class="row g-4 mb-4">
    <!-- Platform User Role Distribution -->
    <div class="col-12 col-lg-6">
        <div class="card-custom p-4">
            <h5 class="fw-bold text-brand-navy mb-3">User Base Breakdown</h5>
            <div style="max-height: 300px;" class="d-flex justify-content-center">
                <canvas id="userDistChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Event Category Breakdown -->
    <div class="col-12 col-lg-6">
        <div class="card-custom p-4">
            <h5 class="fw-bold text-brand-navy mb-3">Events by Impact Sector</h5>
            <div style="max-height: 300px;" class="d-flex justify-content-center">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card-custom p-4 mb-4">
    <h5 class="fw-bold text-brand-navy mb-3">Volunteer Service Hours by Month</h5>
    <div style="max-height: 320px;">
        <canvas id="hoursTrendChart"></canvas>
    </div>
</div>
<div class="card-custom p-4 mb-4"><h5 class="fw-bold text-brand-navy mb-3">Approved Donations by Month</h5><div style="max-height: 320px;"><canvas id="donationsTrendChart"></canvas></div></div>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. User Distribution Donut Chart
    const ctxUser = document.getElementById('userDistChart').getContext('2d');
    new Chart(ctxUser, {
        type: 'doughnut',
        data: {
            labels: ['Volunteers', 'Donors', 'NGOs'],
            datasets: [{
                data: [<?php echo $volCount; ?>, <?php echo $donorCount; ?>, <?php echo $ngoCount; ?>],
                backgroundColor: ['#B97A57', '#F4B400', '#4E3629']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    // 2. Category Pie Chart
    const ctxCat = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctxCat, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode($catLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($catCounts); ?>,
                backgroundColor: ['#4E3629', '#B97A57', '#F4B400', '#17a2b8', '#6610f2', '#fd7e14']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    // 3. Monthly verified hours. Data is supplied by PHP/MySQL.
    const ctxTrend = document.getElementById('hoursTrendChart').getContext('2d');
    new Chart(ctxTrend, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($hoursMonthly, 'label')); ?>,
            datasets: [{
                label: 'Service Hours Granted',
                data: <?php echo json_encode(array_map('intval', array_column($hoursMonthly, 'hours'))); ?>,
                borderColor: '#B97A57',
                backgroundColor: 'rgba(185, 122, 87, 0.1)',
                fill: true,
                tension: 0.3
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
    new Chart(document.getElementById('donationsTrendChart'), {
        type: 'bar', data: { labels: <?php echo json_encode(array_column($monthly, 'label')); ?>, datasets: [{ label: 'Approved donations (₹)', data: <?php echo json_encode(array_map('floatval', array_column($monthly, 'donations'))); ?>, backgroundColor: '#4E3629', borderRadius: 6 }] },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
});
</script>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
