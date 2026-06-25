<?php
/**
 * Notification Inbox
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/Notification.php';
require_once APP_PATH . '/controllers/NotificationController.php';

AuthMiddleware::check();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'read_all') {
    NotificationController::readAll();
}

$notifications = Notification::byUser($user['id'], 50);

$pageTitle = 'Notifikasi Sistem';

ob_start();
?>

<div class="flex-between mb-4">
    <h2>Notifikasi Sistem</h2>
    
    <form action="" method="POST" style="margin: 0;">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="read_all">
        <button type="submit" class="btn btn-outline">
            <i class='bx bx-check-double'></i> Tandai Semua Dibaca
        </button>
    </form>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
            <div class="text-center p-5">
                <i class='bx bx-bell text-muted' style="font-size: 64px; margin-bottom: 16px;"></i>
                <h3 class="text-muted">Tidak ada notifikasi</h3>
                <p class="text-sm text-muted">Anda belum memiliki notifikasi apapun saat ini.</p>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column;">
                <?php foreach ($notifications as $n): ?>
                    <div style="display: flex; gap: 16px; padding: 16px 24px; border-bottom: 1px solid var(--border-light); background: <?= $n['is_read'] ? 'transparent' : 'var(--primary-50)' ?>; transition: background 0.2s;">
                        <div style="width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; background: <?= $n['is_read'] ? 'var(--gray-200)' : 'white' ?>; color: <?= $n['is_read'] ? 'var(--gray-500)' : 'var(--primary-600)' ?>; font-size: 24px; border: 1px solid var(--border-light);">
                            <?php if ($n['type'] == 'module_new'): ?>
                                <i class='bx bx-book-open'></i>
                            <?php elseif ($n['type'] == 'quiz_new'): ?>
                                <i class='bx bx-task'></i>
                            <?php else: ?>
                                <i class='bx bx-info-circle'></i>
                            <?php endif; ?>
                        </div>
                        
                        <div style="flex: 1;">
                            <div class="flex-between mb-1">
                                <div class="font-bold text-primary" style="font-size: 15px;"><?= htmlspecialchars($n['title']) ?></div>
                                <div class="text-xs text-muted"><?= timeAgo($n['created_at']) ?></div>
                            </div>
                            <div style="color: var(--text-secondary); font-size: 14px; margin-bottom: 8px;">
                                <?= htmlspecialchars($n['message']) ?>
                            </div>
                            
                            <?php if ($n['link']): ?>
                                <form action="<?= APP_URL ?>/public/notifications/read.php" method="POST" style="margin: 0; display: inline-block;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= $n['id'] ?>">
                                    <input type="hidden" name="link" value="<?= htmlspecialchars($n['link']) ?>">
                                    <button type="submit" class="btn btn-sm btn-primary">Lihat Detail</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
