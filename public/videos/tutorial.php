<?php
/**
 * Video Tutorial Listing Page
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/VideoTutorial.php';
require_once APP_PATH . '/models/Module.php';

AuthMiddleware::check();
$user = currentUser();

$keyword = sanitize($_GET['q'] ?? '');
$moduleId = isset($_GET['module_id']) ? intval($_GET['module_id']) : null;

// Get data
if ($moduleId) {
    $videos = VideoTutorial::byModule($moduleId);
} else {
    $query = "SELECT v.*, m.title as module_title, u.name as teacher_name 
              FROM video_tutorials v 
              LEFT JOIN modules m ON v.module_id = m.id
              LEFT JOIN users u ON v.teacher_id = u.id";
              
    $params = [];
    if ($keyword) {
        $query .= " WHERE v.title LIKE ? OR v.description LIKE ?";
        $params[] = "%$keyword%";
        $params[] = "%$keyword%";
    }
    $query .= " ORDER BY v.created_at DESC";
    
    $videos = Database::fetchAll($query, $params);
}

// Get all published modules for filter
$modules = Module::all(true);

$pageTitle = 'Video Tutorial';

ob_start();
?>

<div class="flex-between mb-4 flex-wrap" style="gap: 16px;">
    <div>
        <h2 style="margin: 0;">Galeri Video Tutorial</h2>
        <p class="text-muted m-0">Belajar dari demonstrasi visual langkah demi langkah.</p>
    </div>
    
    <?php if ($user['role'] === 'teacher' || $user['role'] === 'admin'): ?>
        <a href="<?= APP_URL ?>/public/videos/manage.php" class="btn btn-outline text-primary">
            <i class='bx bx-cog'></i> Kelola Video
        </a>
    <?php endif; ?>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body p-3">
        <form action="" method="GET" class="flex" style="gap: 16px; flex-wrap: wrap; align-items: center;">
            <div style="flex: 1; min-width: 200px; position: relative;">
                <i class='bx bx-search' style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px;"></i>
                <input type="text" name="q" class="form-control" placeholder="Cari video..." value="<?= htmlspecialchars($keyword) ?>" style="padding-left: 40px; margin: 0;">
            </div>
            
            <div style="min-width: 200px;">
                <select name="module_id" class="form-control" style="margin: 0;" onchange="this.form.submit()">
                    <option value="">Semua Modul</option>
                    <?php foreach ($modules as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= $moduleId == $m['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(truncate($m['title'], 40)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <?php if($keyword || $moduleId): ?>
                <a href="<?= APP_URL ?>/public/videos/tutorial.php" class="btn btn-ghost">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Video Grid -->
<?php if (empty($videos)): ?>
    <div class="empty-state card">
        <i class='bx bx-video-recording empty-icon'></i>
        <h3>Video Tidak Ditemukan</h3>
        <p>Belum ada video tutorial yang tersedia atau sesuai dengan pencarian Anda.</p>
    </div>
<?php else: ?>
    <div class="grid grid-3">
        <?php foreach ($videos as $v): ?>
            <div class="card" style="display: flex; flex-direction: column; height: 100%;">
                <div style="position: relative; padding-top: 56.25%; background: var(--gray-200); cursor: pointer;" onclick="window.location.href='<?= APP_URL ?>/public/videos/detail.php?id=<?= $v['id'] ?>'">
                    <?php if ($v['thumbnail']): ?>
                        <img src="<?= $v['thumbnail'] ?>" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: var(--gray-400);">
                            <i class='bx bx-video' style="font-size: 48px;"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s; border-radius: var(--radius-lg) var(--radius-lg) 0 0;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=0">
                        <i class='bx bx-play-circle' style="font-size: 64px; color: white;"></i>
                    </div>
                    
                    <?php if ($v['duration']): ?>
                        <span class="badge" style="position: absolute; bottom: 10px; right: 10px; background: rgba(0,0,0,0.8); color: white; border: none; font-size: 11px;">
                            <?= htmlspecialchars($v['duration']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="card-body" style="flex: 1; display: flex; flex-direction: column;">
                    <h3 style="font-size: 16px; margin-bottom: 8px; line-height: 1.4;">
                        <a href="<?= APP_URL ?>/public/videos/detail.php?id=<?= $v['id'] ?>">
                            <?= htmlspecialchars($v['title']) ?>
                        </a>
                    </h3>
                    
                    <?php if ($v['module_title']): ?>
                        <div class="text-sm text-primary font-medium mb-2">
                            <i class='bx bx-book-open'></i> <?= htmlspecialchars(truncate($v['module_title'], 30)) ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="text-xs text-muted" style="margin-top: auto; display: flex; justify-content: space-between;">
                        <span><i class='bx bx-user'></i> <?= htmlspecialchars($v['teacher_name'] ?? 'Guru') ?></span>
                        <span><i class='bx bx-time-five'></i> <?= timeAgo($v['created_at']) ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
