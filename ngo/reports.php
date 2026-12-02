<?php
/**
 * ImpactOne — NGO Reports
 * NGO event, volunteer and donation reports
 */
require_once __DIR__ . '/../config/app.php';
require_ngo();

$ngoId = $_SESSION['ngo_id'];

// Fetch report data
try {
    // Event statistics
    $eventStats = $pdo->prepare("
        SELECT 
            COUNT(*) as total_events,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_events,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_events,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_events
        FROM events WHERE ngo_id = ?
    ");
    $eventStats->execute([$ngoId]);
    $eventData = $eventStats->fetch();
    
    // Volunteer statistics
    $volunteerStats = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT ea.volunteer_id) as total_volunteers,
            SUM(CASE WHEN ea.status = 'pending' THEN 1 ELSE 0 END) as pending_applications,
            SUM(CASE WHEN ea.status = 'approved' THEN 1 ELSE 0 END) as approved_volunteers,
            SUM(CASE WHEN ea.status = 'attended' THEN 1 ELSE 0 END) as attended_volunteers
        FROM event_applications ea
        JOIN events e ON ea.event_id = e.id
        WHERE e.ngo_id = ?
    ");
    $volunteerStats->execute([$ngoId]);
    $volunteerData = $volunteerStats->fetch();
    
    // Donation statistics
    $donationStats = $pdo->prepare("
        SELECT 
            COUNT(*) as total_donations,
            SUM(CASE WHEN donation_type = 'money' THEN amount ELSE 0 END) as money_raised,
            SUM(CASE WHEN donation_type != 'money' THEN 1 ELSE 0 END) as in_kind_donations,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_donations
        FROM donations d
        WHERE d.ngo_id = ?
    ");
    $donationStats->execute([$ngoId]);
    $donationData = $donationStats->fetch();

    // Campaign funding may be updated by the NGO before individual donation
    // records are imported; include it so reports reflect the campaign total.
    $campaignFunding = $pdo->prepare("SELECT COALESCE(SUM(raised_amount), 0) FROM campaigns WHERE ngo_id = ?");
    $campaignFunding->execute([$ngoId]);
    $donationData['money_raised'] = max((float) ($donationData['money_raised'] ?: 0), (float) $campaignFunding->fetchColumn());
    
    // Recent activity
    $recentActivity = $pdo->prepare("
        SELECT 'event' as type, title as description, created_at, status 
        FROM events WHERE ngo_id = ?
        UNION ALL
        SELECT 'donation' as type, CONCAT('Donation: ', donation_type) as description, created_at, status 
        FROM donations d WHERE d.ngo_id = ?
        ORDER BY created_at DESC LIMIT 10
    ");
    $recentActivity->execute([$ngoId, $ngoId]);
    $activityList = $recentActivity->fetchAll();

    $impactStmt = $pdo->prepare("SELECT e.title, e.category, COUNT(ea.id) AS registered_volunteers, SUM(ea.status IN ('approved','attended')) AS approved_volunteers, SUM(ea.status = 'attended') AS attended_volunteers, COALESCE(SUM(CASE WHEN ea.status = 'attended' AND a.verified_by_ngo = 1 THEN a.hours_credited ELSE 0 END), 0) AS verified_hours FROM events e LEFT JOIN event_applications ea ON ea.event_id = e.id LEFT JOIN attendance a ON a.application_id = ea.id WHERE e.ngo_id = ? AND e.status = 'completed' GROUP BY e.id ORDER BY e.event_date DESC");
    $impactStmt->execute([$ngoId]); $eventImpactReports = $impactStmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Reports error: " . $e->getMessage());
    $eventData = ['total_events' => 0, 'approved_events' => 0, 'completed_events' => 0, 'pending_events' => 0];
    $volunteerData = ['total_volunteers' => 0, 'pending_applications' => 0, 'approved_volunteers' => 0, 'attended_volunteers' => 0];
    $donationData = ['total_donations' => 0, 'money_raised' => 0, 'in_kind_donations' => 0, 'approved_donations' => 0];
    $activityList = [];
    $eventImpactReports = [];
}

$pageTitle = 'ImpactOne | NGO Reports';
$pageStyles = '
    .stat-card {
        transition: transform 0.2s ease;
    }
    .stat-card:hover {
        transform: translateY(-4px);
    }
    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    .report-section {
        margin-bottom: 2rem;
    }
';
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-0">Reports & Analytics</h2>
            <p class="text-muted mb-0 small">Overview of your NGO's performance and impact</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-2"></i>Print Report
            </button>
            <button onclick="exportCSV()" class="btn btn-outline-primary">
                <i class="bi bi-download me-2"></i>Export CSV
            </button>
        </div>
    </div>
    
    <!-- Event Statistics -->
    <div class="report-section">
        <h6 class="fw-bold mb-3"><i class="bi bi-calendar-event me-2"></i>Event Statistics</h6>
        <div class="row g-3">
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Total Events</div>
                            <div class="fw-bold fs-5"><?php echo $eventData['total_events']; ?></div>
                        </div>
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Approved</div>
                            <div class="fw-bold fs-5"><?php echo $eventData['approved_events']; ?></div>
                        </div>
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="bi bi-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Completed</div>
                            <div class="fw-bold fs-5"><?php echo $eventData['completed_events']; ?></div>
                        </div>
                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                            <i class="bi bi-flag-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Pending</div>
                            <div class="fw-bold fs-5"><?php echo $eventData['pending_events']; ?></div>
                        </div>
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-clock"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Volunteer Statistics -->
    <div class="report-section">
        <h6 class="fw-bold mb-3"><i class="bi bi-people-fill me-2"></i>Volunteer Statistics</h6>
        <div class="row g-3">
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Total Volunteers</div>
                            <div class="fw-bold fs-5"><?php echo $volunteerData['total_volunteers']; ?></div>
                        </div>
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-person-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Pending</div>
                            <div class="fw-bold fs-5"><?php echo $volunteerData['pending_applications']; ?></div>
                        </div>
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Approved</div>
                            <div class="fw-bold fs-5"><?php echo $volunteerData['approved_volunteers']; ?></div>
                        </div>
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="bi bi-person-check"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Attended</div>
                            <div class="fw-bold fs-5"><?php echo $volunteerData['attended_volunteers']; ?></div>
                        </div>
                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                            <i class="bi bi-person-check-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Donation Statistics -->
    <div class="report-section">
        <h6 class="fw-bold mb-3"><i class="bi bi-currency-rupee me-2"></i>Donation Statistics</h6>
        <div class="row g-3">
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Total Donations</div>
                            <div class="fw-bold fs-5"><?php echo $donationData['total_donations']; ?></div>
                        </div>
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-gift"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Money Raised</div>
                            <div class="fw-bold fs-5">₹<?php echo number_format($donationData['money_raised'] ?: 0); ?></div>
                        </div>
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="bi bi-cash-coin"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">In-Kind Donations</div>
                            <div class="fw-bold fs-5"><?php echo $donationData['in_kind_donations']; ?></div>
                        </div>
                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                            <i class="bi bi-box-seam"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Approved</div>
                            <div class="fw-bold fs-5"><?php echo $donationData['approved_donations']; ?></div>
                        </div>
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="bi bi-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="report-section">
        <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart-line me-2"></i>Event Impact Report</h6>
        <div class="card-custom table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Event</th><th>Category</th><th>Registered</th><th>Approved</th><th>Attended</th><th>Verified hours</th><th>Completion rate</th></tr></thead><tbody><?php if (!$eventImpactReports): ?><tr><td colspan="7" class="text-center text-muted py-4">Completed events will appear here.</td></tr><?php else: foreach ($eventImpactReports as $report): $rate = $report['registered_volunteers'] ? round($report['attended_volunteers'] * 100 / $report['registered_volunteers']) : 0; ?><tr><td class="fw-semibold"><?php echo htmlspecialchars($report['title']); ?></td><td><?php echo htmlspecialchars($report['category']); ?></td><td><?php echo (int) $report['registered_volunteers']; ?></td><td><?php echo (int) $report['approved_volunteers']; ?></td><td><?php echo (int) $report['attended_volunteers']; ?></td><td><?php echo (int) $report['verified_hours']; ?></td><td><?php echo $rate; ?>%</td></tr><?php endforeach; endif; ?></tbody></table></div>
    </div>
    
    <!-- Recent Activity -->
    <div class="report-section">
        <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-2"></i>Recent Activity</h6>
        <div class="card-custom">
            <?php if (empty($activityList)): ?>
                <div class="p-4 text-center text-muted">
                    <i class="bi bi-inbox fs-1 mb-2"></i>
                    <p>No recent activity</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Type</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activityList as $activity): ?>
                                <tr>
                                    <td>
                                        <?php
                                        $typeIcon = match($activity['type']) {
                                            'event' => 'bi-calendar-event text-primary',
                                            'donation' => 'bi-gift text-success',
                                            default => 'bi-activity text-muted'
                                        };
                                        ?>
                                        <i class="bi <?php echo $typeIcon; ?> me-2"></i>
                                        <?php echo ucfirst($activity['type']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($activity['description']); ?></td>
                                    <td>
                                        <?php
                                        $statusClass = match($activity['status']) {
                                            'approved' => 'bg-success',
                                            'pending' => 'bg-warning',
                                            'rejected' => 'bg-danger',
                                            'completed' => 'bg-info',
                                            'active' => 'bg-success',
                                            default => 'bg-secondary'
                                        };
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($activity['status']); ?></span>
                                    </td>
                                    <td class="text-muted small"><?php echo date('M d, Y g:i A', strtotime($activity['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function exportCSV() {
    const data = [
        ['Report Type', 'Metric', 'Value'],
        ['Events', 'Total Events', '<?php echo $eventData['total_events']; ?>'],
        ['Events', 'Approved', '<?php echo $eventData['approved_events']; ?>'],
        ['Events', 'Completed', '<?php echo $eventData['completed_events']; ?>'],
        ['Events', 'Pending', '<?php echo $eventData['pending_events']; ?>'],
        ['Volunteers', 'Total Volunteers', '<?php echo $volunteerData['total_volunteers']; ?>'],
        ['Volunteers', 'Pending Applications', '<?php echo $volunteerData['pending_applications']; ?>'],
        ['Volunteers', 'Approved', '<?php echo $volunteerData['approved_volunteers']; ?>'],
        ['Volunteers', 'Attended', '<?php echo $volunteerData['attended_volunteers']; ?>'],
        ['Donations', 'Total Donations', '<?php echo $donationData['total_donations']; ?>'],
        ['Donations', 'Money Raised', '<?php echo $donationData['money_raised'] ?: 0; ?>'],
        ['Donations', 'In-Kind Donations', '<?php echo $donationData['in_kind_donations']; ?>'],
        ['Donations', 'Approved', '<?php echo $donationData['approved_donations']; ?>']
    ];
    
    let csvContent = "data:text/csv;charset=utf-8,";
    data.forEach(row => {
        csvContent += row.join(",") + "\n";
    });
    
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "ngo_report_<?php echo date('Y-m-d'); ?>.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
