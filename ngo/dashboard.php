<?php
/**
 * ImpactOne — NGO Dashboard
 * NGO overview: events, volunteers, campaigns and donations
 */
require_once __DIR__ . '/../config/app.php';
require_ngo();

$ngoId = $_SESSION['ngo_id'];

// Fetch dashboard statistics
try {
    // Total events
    $totalEvents = $pdo->prepare("SELECT COUNT(*) FROM events WHERE ngo_id = ?");
    $totalEvents->execute([$ngoId]);
    $totalEventsCount = $totalEvents->fetchColumn();
    
    // Active campaigns
    $activeCampaigns = $pdo->prepare("SELECT COUNT(*) FROM campaigns WHERE ngo_id = ? AND status = 'active'");
    $activeCampaigns->execute([$ngoId]);
    $activeCampaignsCount = $activeCampaigns->fetchColumn();
    
    // Total volunteers
    $totalVolunteers = $pdo->prepare("SELECT COUNT(DISTINCT volunteer_id) FROM event_applications ea JOIN events e ON ea.event_id = e.id WHERE e.ngo_id = ? AND ea.status IN ('approved', 'attended')");
    $totalVolunteers->execute([$ngoId]);
    $totalVolunteersCount = $totalVolunteers->fetchColumn();
    
    // Total donations raised
    $totalDonations = $pdo->prepare("SELECT SUM(amount) FROM donations WHERE ngo_id = ? AND status = 'approved'");
    $totalDonations->execute([$ngoId]);
    $totalDonationsAmount = $totalDonations->fetchColumn() ?: 0;
    
    // Recent event registrations
    $recentRegistrations = $pdo->prepare("
        SELECT ea.*, u.name as volunteer_name, e.title as event_title 
        FROM event_applications ea 
        JOIN users u ON ea.volunteer_id = u.id 
        JOIN events e ON ea.event_id = e.id 
        WHERE e.ngo_id = ? 
        ORDER BY ea.created_at DESC 
        LIMIT 5
    ");
    $recentRegistrations->execute([$ngoId]);
    $recentRegistrationsList = $recentRegistrations->fetchAll();
    
    // NGO details for verification status
    $ngoDetails = $pdo->prepare("SELECT * FROM ngos WHERE id = ?");
    $ngoDetails->execute([$ngoId]);
    $ngo = $ngoDetails->fetch();
    
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $totalEventsCount = 0;
    $activeCampaignsCount = 0;
    $totalVolunteersCount = 0;
    $totalDonationsAmount = 0;
    $recentRegistrationsList = [];
    $ngo = [];
}

$pageTitle = 'ImpactOne | NGO Dashboard';
$pageStyles = <<<'CSS'
    .stat-card {
        transition: transform 0.2s ease;
    }
    .stat-card:hover {
        transform: translateY(-4px);
    }
    .stat-icon {
        width: 56px;
        height: 56px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
CSS;
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <?php if ($ngo && $ngo['verification_status'] === 'pending'): ?>
        <div class="alert alert-warning alert-dismissible fade show rounded-4 mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
                <div>
                    <strong>Verification Pending</strong> - Your NGO profile is under review. Some features may be limited until verification is complete.
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card-custom stat-card">
                <div class="stat-card">
                    <div>
                        <h6 class="text-muted mb-1">Total Events</h6>
                        <h3 class="fw-bold mb-0"><?php echo $totalEventsCount; ?></h3>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-calendar-event"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card-custom stat-card">
                <div class="stat-card">
                    <div>
                        <h6 class="text-muted mb-1">Active Campaigns</h6>
                        <h3 class="fw-bold mb-0"><?php echo $activeCampaignsCount; ?></h3>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-gift"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card-custom stat-card">
                <div class="stat-card">
                    <div>
                        <h6 class="text-muted mb-1">Total Volunteers</h6>
                        <h3 class="fw-bold mb-0"><?php echo $totalVolunteersCount; ?></h3>
                    </div>
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card-custom stat-card">
                <div class="stat-card">
                    <div>
                        <h6 class="text-muted mb-1">Donations Raised</h6>
                        <h3 class="fw-bold mb-0">₹<?php echo number_format($totalDonationsAmount); ?></h3>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-currency-rupee"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Recent Registrations -->
        <div class="col-lg-8">
            <div class="card-custom p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Recent Volunteer Registrations</h5>
                    <a href="manage-volunteers.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                
                <?php if (empty($recentRegistrationsList)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 mb-3"></i>
                        <p>No volunteer registrations yet</p>
                        <a href="create-event.php" class="btn btn-primary">Create an Event</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Volunteer</th>
                                    <th>Event</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentRegistrationsList as $reg): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-medium"><?php echo htmlspecialchars($reg['volunteer_name']); ?></div>
                                        </td>
                                        <td><?php echo htmlspecialchars($reg['event_title']); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($reg['status']) {
                                                'pending' => 'bg-warning',
                                                'approved' => 'bg-success',
                                                'rejected' => 'bg-danger',
                                                'attended' => 'bg-info',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($reg['status']); ?></span>
                                        </td>
                                        <td class="text-muted small"><?php echo date('M d, Y', strtotime($reg['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="col-lg-4">
            <div class="card-custom p-4">
                <h5 class="fw-bold mb-4">Quick Actions</h5>
                <div class="d-grid gap-3">
                    <a href="create-event.php" class="btn btn-primary">
                        <i class="bi bi-calendar-plus me-2"></i>Create New Event
                    </a>
                    <a href="create-campaign.php" class="btn btn-success">
                        <i class="bi bi-gift-fill me-2"></i>Start Campaign
                    </a>
                    <a href="manage-volunteers.php" class="btn btn-info">
                        <i class="bi bi-people-fill me-2"></i>Manage Volunteers
                    </a>
                    <a href="manage-donations.php" class="btn btn-outline-primary">
                        <i class="bi bi-cash-stack me-2"></i>Review Donations
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
