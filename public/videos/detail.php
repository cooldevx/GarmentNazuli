<?php
/**
 * Watch Video Detail
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/VideoTutorial.php';
require_once APP_PATH . '/models/Module.php';
require_once APP_PATH . '/models/LearningHistory.php';

AuthMiddleware::check();
$user = currentUser();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$video = VideoTutorial::find($id);

if (!$video) {
    setFlash('danger', 'Video tidak ditemukan.');
    redirect('/public/videos/tutorial.php');
}

// Ensure the module is accessible if linked
if ($video['module_id']) {
    $module = Module::find($video['module_id']);
    if ($user['role'] === 'student' && $module && !$module['is_published']) {
        setFlash('warning', 'Video dari modul yang belum dirilis tidak dapat diakses.');
        redirect('/public/videos/tutorial.php');
    }
} else {
    $module = null;
}

// Log history
if ($user['role'] === 'student') {
    LearningHistory::log($user['id'], 'watch_video', $video['module_id'], null, "/public/videos/detail.php?id=$id");
}

$pageTitle = $video['title'];

// Parse YouTube URL to get embed code
$embedUrl = '';
preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $video['video_url'], $match);
if (isset($match[1])) {
    $embedUrl = "https://www.youtube.com/embed/" . $match[1] . "?autoplay=0&rel=0";
} else {
    // If not YouTube, assuming direct video link
    $embedUrl = $video['video_url'];
}

ob_start();
?>

<div class="mb-4">
    <a href="<?= APP_URL ?>/public/videos/tutorial.php<?= $module ? '?module_id='.$module['id'] : '' ?>" class="text-muted" style="display: inline-flex; align-items: center; gap: 4px; margin-bottom: 16px;">
        <i class='bx bx-arrow-back'></i> Kembali ke Galeri
    </a>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr; gap: 24px;">
    <!-- Main Video Section -->
    <div style="grid-column: 1 / -1; @media(min-width: 992px) { grid-column: span 1; }">
        <div class="card mb-4" style="overflow: hidden;">
            <?php if (strpos($embedUrl, 'youtube.com') !== false): ?>
                <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                    <iframe src="<?= $embedUrl ?>" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                </div>
            <?php else: ?>
                <!-- Direct Video -->
                <video controls style="width: 100%; max-height: 500px; background: #000;">
                    <source src="<?= htmlspecialchars($embedUrl) ?>" type="video/mp4">
                    Browser Anda tidak mendukung video tag.
                </video>
            <?php endif; ?>
            
            <div class="card-body">
                <h1 style="font-size: 24px; margin-bottom: 12px;"><?= htmlspecialchars($video['title'] ?? '') ?></h1>
                
                <div class="flex-between text-muted text-sm pb-4" style="border-bottom: 1px solid var(--border-light); margin-bottom: 20px;">
                    <div style="display: flex; gap: 16px;">
                        <span><i class='bx bx-user'></i> <?= htmlspecialchars($video['teacher_name'] ?? 'Guru') ?></span>
                        <span><i class='bx bx-calendar'></i> <?= formatDate($video['created_at'], 'short') ?></span>
                    </div>
                </div>
                
                <div style="line-height: 1.6; color: var(--text-secondary); white-space: pre-wrap; font-size: 15px;"><?= htmlspecialchars($video['description'] ?? '') ?></div>
            </div>
        </div>
    </div>
    
    <!-- Sidebar -->
    <div>
        <?php if ($module): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h3>Bagian dari Modul</h3>
            </div>
            <div class="card-body">
                <div style="display: flex; gap: 16px; align-items: flex-start;">
                    <?php if ($module['thumbnail']): ?>
                        <img src="<?= thumbnailUrl($module['thumbnail']) ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: var(--radius-sm); flex-shrink: 0;">
                    <?php else: ?>
                        <div style="width: 80px; height: 80px; background: var(--primary-100); color: var(--primary-500); display: flex; align-items: center; justify-content: center; border-radius: var(--radius-sm); font-size: 32px; flex-shrink: 0;">
                            <i class='bx bx-book-open'></i>
                        </div>
                    <?php endif; ?>
                    
                    <div>
                        <h4 style="margin-bottom: 4px; font-size: 14px; line-height: 1.3;">
                            <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $module['id'] ?>" style="color: var(--text-primary);">
                                <?= htmlspecialchars($module['title']) ?>
                            </a>
                        </h4>
                        <span class="badge badge-primary text-xs"><?= htmlspecialchars(ucfirst($module['category'])) ?></span>
                    </div>
                </div>
                
                <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $module['id'] ?>" class="btn btn-outline btn-block mt-3">Baca Materi Lengkap</a>
            </div>
        </div>
        <?php endif; ?>
        
        <?php 
        // Get other videos from same module or recent
        if ($module) {
            $otherVideos = array_filter(VideoTutorial::byModule($module['id']), function($v) use ($id) { return $v['id'] != $id; });
            $title = "Video Lain di Modul Ini";
        } else {
            // Get generic recent videos (mock)
            $otherVideos = [];
            $title = "Video Terkait";
        }
        
        if (!empty($otherVideos)):
        ?>
        <div class="card">
            <div class="card-header">
                <h3><?= $title ?></h3>
            </div>
            <div class="card-body p-0">
                <div style="display: flex; flex-direction: column;">
                    <?php foreach (array_slice($otherVideos, 0, 4) as $v): ?>
                        <a href="<?= APP_URL ?>/public/videos/detail.php?id=<?= $v['id'] ?>" style="display: flex; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--border-light); text-decoration: none; transition: background 0.2s;" onmouseover="this.style.background='var(--bg-hover)'" onmouseout="this.style.background='transparent'">
                            <div style="width: 100px; height: 60px; background: var(--gray-200); border-radius: 4px; overflow: hidden; flex-shrink: 0; position: relative;">
                                <?php if ($v['thumbnail']): ?>
                                    <img src="<?= $v['thumbnail'] ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php endif; ?>
                                <div style="position: absolute; bottom: 4px; right: 4px; background: rgba(0,0,0,0.8); color: white; font-size: 9px; padding: 1px 4px; border-radius: 2px;">
                                    <?= htmlspecialchars($v['duration']) ?>
                                </div>
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-weight: 500; font-size: 13px; color: var(--text-primary); line-height: 1.3; margin-bottom: 4px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    <?= htmlspecialchars($v['title']) ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
