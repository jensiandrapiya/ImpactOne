<?php
/**
 * Admin User Management Page
 * Allows viewing, searching, and managing platform users across all roles.
 */
require_once __DIR__ . '/../config/app.php';
require_admin();

$pageTitle = 'ImpactOne | User Management';

// Handle Status Toggle (Suspend / Activate)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $userId = intval($_POST['user_id']);
        $newStatus = $_POST['status'] === 'suspended' ? 'suspended' : 'active';
        
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $userId]);
        
        log_activity($pdo, $_SESSION['admin_id'], 'admin', 'User Status Changed', "User #{$userId} status changed to {$newStatus}");
        set_flash_message('success', "User status updated to {$newStatus}.");
        header("Location: " . BASE_URL . "/admin/user-management.php");
        exit();
    }
}

// Search & Filter Query
$search = trim($_GET['q'] ?? '');
$roleFilter = trim($_GET['role'] ?? 'all');

$sql = "SELECT id, name, email, role, avatar, status, created_at FROM users WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (name LIKE ? OR email LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($roleFilter !== 'all') {
    $sql .= " AND role = ?";
    $params[] = $roleFilter;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="card-custom p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-brand-navy">User & Account Management</h4>
            <p class="text-muted small mb-0">Overview and moderation of all registered volunteers, donors, and account credentials.</p>
        </div>
    </div>

    <!-- Search and Filters -->
    <form method="GET" action="" class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-form-control" placeholder="Search users by name or email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
        </div>
        <div class="col-6 col-md-4">
            <select name="role" class="form-select">
                <option value="all" <?php echo $roleFilter === 'all' ? 'selected' : ''; ?>>All User Roles</option>
                <option value="volunteer" <?php echo $roleFilter === 'volunteer' ? 'selected' : ''; ?>>Volunteers</option>
                <option value="donor" <?php echo $roleFilter === 'donor' ? 'selected' : ''; ?>>Donors</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <button type="submit" class="btn btn-brand-success w-100 rounded-3">Filter</button>
        </div>
    </form>

    <!-- Users Table -->
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Registered Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No matching users found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-avatar" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                        <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                    </div>
                                    <span class="fw-bold"><?php echo htmlspecialchars($u['name']); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $u['role'] === 'volunteer' ? 'info' : 'warning'; ?> text-dark text-capitalize">
                                    <?php echo htmlspecialchars($u['role']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $u['status'] === 'active' ? 'success' : 'danger'; ?>">
                                    <?php echo ucfirst($u['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                            <td class="text-end">
                                <form method="POST" action="" class="d-inline">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <input type="hidden" name="status" value="<?php echo $u['status'] === 'active' ? 'suspended' : 'active'; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-<?php echo $u['status'] === 'active' ? 'danger' : 'success'; ?> rounded-pill">
                                        <?php echo $u['status'] === 'active' ? 'Suspend' : 'Activate'; ?>
                                    </button>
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
