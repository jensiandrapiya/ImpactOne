<?php
require_once __DIR__ . '/config/app.php';
if (is_admin_logged_in()) { $recipientId = (int) $_SESSION['admin_id']; $recipientType = 'admin'; }
elseif (is_ngo_logged_in()) { $recipientId = (int) $_SESSION['ngo_id']; $recipientType = 'ngo'; }
elseif (is_user_logged_in()) { $recipientId = (int) $_SESSION['user_id']; $recipientType = 'user'; }
else { redirect('login.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    if (($_POST['action'] ?? '') === 'all') $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE recipient_id = ? AND recipient_type = ?');
    else { $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND recipient_id = ? AND recipient_type = ?'); }
    $stmt->execute(($_POST['action'] ?? '') === 'all' ? [$recipientId, $recipientType] : [(int) ($_POST['notification_id'] ?? 0), $recipientId, $recipientType]);
    header('Location: notifications.php'); exit;
}
$stmt = $pdo->prepare('SELECT * FROM notifications WHERE recipient_id = ? AND recipient_type = ? ORDER BY created_at DESC LIMIT 100'); $stmt->execute([$recipientId, $recipientType]); $notifications = $stmt->fetchAll();
$pageTitle = 'ImpactOne | Notifications'; include __DIR__ . '/includes/dashboard-header.php';
?>
<div class="container-fluid py-4"><div class="d-flex justify-content-between align-items-center mb-4"><div><h2 class="h4 fw-bold mb-0">Notifications</h2><p class="text-muted small mb-0">Your platform activity and updates.</p></div><form method="post"><?php csrf_field(); ?><button name="action" value="all" class="btn btn-outline-secondary btn-sm">Mark all as read</button></form></div><div class="card-custom"><div class="list-group list-group-flush"><?php if (!$notifications): ?><div class="p-5 text-center text-muted">No notifications yet.</div><?php endif; foreach ($notifications as $notification): ?><div class="list-group-item p-3 <?php echo !$notification['is_read'] ? 'bg-light' : ''; ?>"><div class="d-flex gap-3"><i class="bi bi-bell-fill text-brand-orange mt-1"></i><div class="flex-grow-1"><div class="fw-semibold"><?php echo htmlspecialchars($notification['title']); ?></div><div class="small text-muted"><?php echo htmlspecialchars($notification['message']); ?></div><div class="small text-muted mt-1"><?php echo date('M d, Y h:i A', strtotime($notification['created_at'])); ?></div></div><?php if (!$notification['is_read']): ?><form method="post"><?php csrf_field(); ?><input type="hidden" name="notification_id" value="<?php echo (int) $notification['id']; ?>"><button name="action" value="one" class="btn btn-sm btn-outline-secondary">Read</button></form><?php endif; ?></div></div><?php endforeach; ?></div></div></div>
<?php include __DIR__ . '/includes/dashboard-footer.php'; ?>
