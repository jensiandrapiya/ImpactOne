<?php
/**
 * Admin Notifications & Broadcast System
 */
require_once __DIR__ . '/../config/app.php';
require_admin();

$pageTitle = 'ImpactOne | Send Notifications';

// Handle Broadcast
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_notification') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $target = $_POST['target_role'];
        $title = trim($_POST['title']);
        $message = trim($_POST['message']);

        if (!empty($title) && !empty($message)) {
            if ($target === 'ngo') {
                $stmt = $pdo->query("SELECT id FROM ngos");
                while ($r = $stmt->fetch()) {
                    $ins = $pdo->prepare("INSERT INTO notifications (recipient_id, recipient_type, title, message) VALUES (?, 'ngo', ?, ?)");
                    $ins->execute([$r['id'], $title, $message]);
                }
            } elseif ($target === 'volunteer' || $target === 'donor') {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ?");
                $stmt->execute([$target]);
                while ($r = $stmt->fetch()) {
                    $ins = $pdo->prepare("INSERT INTO notifications (recipient_id, recipient_type, title, message) VALUES (?, 'user', ?, ?)");
                    $ins->execute([$r['id'], $title, $message]);
                }
            } else {
                // All users
                $stmtU = $pdo->query("SELECT id FROM users");
                while ($r = $stmtU->fetch()) {
                    $ins = $pdo->prepare("INSERT INTO notifications (recipient_id, recipient_type, title, message) VALUES (?, 'user', ?, ?)");
                    $ins->execute([$r['id'], $title, $message]);
                }
                $stmtN = $pdo->query("SELECT id FROM ngos");
                while ($r = $stmtN->fetch()) {
                    $ins = $pdo->prepare("INSERT INTO notifications (recipient_id, recipient_type, title, message) VALUES (?, 'ngo', ?, ?)");
                    $ins->execute([$r['id'], $title, $message]);
                }
            }

            log_activity($pdo, $_SESSION['admin_id'], 'admin', 'Broadcast Notification', "Notification broadcasted to {$target}");
            set_flash_message('success', 'Notification broadcasted successfully.');
            header("Location: " . BASE_URL . "/admin/notifications.php");
            exit();
        }
    }
}

// Fetch sent notifications log
$stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 15");
$sentNotifications = $stmt->fetchAll();

include __DIR__ . '/../includes/dashboard-header.php';
?>

<div class="row g-4">
    <!-- Notification Form -->
    <div class="col-12 col-lg-5">
        <div class="card-custom p-4">
            <h5 class="fw-bold text-brand-navy mb-3"><i class="bi bi-broadcast me-2 text-warning"></i> Broadcast Notification</h5>
            <form method="POST" action="">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="send_notification">

                <div class="mb-3">
                    <label class="form-label small fw-bold">Target Audience</label>
                    <select name="target_role" class="form-select" required>
                        <option value="all">All Platform Users & NGOs</option>
                        <option value="volunteer">Volunteers Only</option>
                        <option value="donor">Donors Only</option>
                        <option value="ngo">NGO Organizations Only</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Notification Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Platform Maintenance Notice" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Message Content</label>
                    <textarea name="message" class="form-control" rows="4" placeholder="Enter broadcast message text..." required></textarea>
                </div>

                <button type="submit" class="btn btn-brand-success w-100 rounded-pill">
                    <i class="bi bi-send me-1"></i> Send Notification Broadcast
                </button>
            </form>
        </div>
    </div>

    <!-- Recent Sent Notifications -->
    <div class="col-12 col-lg-7">
        <div class="card-custom p-4">
            <h5 class="fw-bold text-brand-navy mb-3"><i class="bi bi-bell-fill me-2 text-primary"></i> Notification Log History</h5>
            <div class="list-group list-group-flush">
                <?php if (empty($sentNotifications)): ?>
                    <div class="text-center py-4 text-muted">No notifications sent yet.</div>
                <?php else: ?>
                    <?php foreach ($sentNotifications as $notif): ?>
                        <div class="list-group-item p-3 border rounded-3 mb-2">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <strong class="text-dark"><?php echo htmlspecialchars($notif['title']); ?></strong>
                                <span class="badge bg-light text-dark"><?php echo ucfirst($notif['recipient_type']); ?></span>
                            </div>
                            <p class="small text-muted mb-1"><?php echo htmlspecialchars($notif['message']); ?></p>
                            <div class="small text-muted" style="font-size: 0.75rem;"><?php echo date('M d, Y H:i', strtotime($notif['created_at'])); ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
