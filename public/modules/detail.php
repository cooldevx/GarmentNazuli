<?php
/**
 * Module Detail Page
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/Module.php';
require_once APP_PATH . '/models/VideoTutorial.php';
require_once APP_PATH . '/models/LearningHistory.php';

AuthMiddleware::check();
$user = currentUser();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$module = Module::find($id);

if (!$module) {
    setFlash('danger', 'Modul tidak ditemukan.');
    redirect('/public/modules/list.php');
}

// Access check for students
if ($user['role'] === 'student' && !$module['is_published']) {
    setFlash('warning', 'Modul ini belum tersedia.');
    redirect('/public/modules/list.php');
}

// Log history and increment views
if ($user['role'] === 'student') {
    LearningHistory::log($user['id'], 'view_module', $module['id'], null, "/public/modules/detail.php?id=$id");
}
Module::incrementView($id);

// Get related videos
$videos = VideoTutorial::byModule($id);

$pageTitle = $module['title'];

// Add block-editor CSS for .module-content article rendering + page-specific styles
$extraCss = '
<link rel="stylesheet" href="' . ASSET_URL . '/css/block-editor.css">
<style>
    .module-header-img {
        width: 100%;
        height: 300px;
        object-fit: cover;
        border-radius: var(--radius-lg);
        margin-bottom: 24px;
    }
    .video-card {
        display: flex;
        gap: 16px;
        padding: 16px;
        border-radius: var(--radius-md);
        border: 1px solid var(--border-light);
        transition: background 0.2s;
    }
    .video-card:hover {
        background: var(--bg-hover);
        border-color: var(--primary-300);
    }
    .video-thumb {
        width: 120px;
        height: 80px;
        border-radius: var(--radius-sm);
        object-fit: cover;
        flex-shrink: 0;
        background: var(--gray-200);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--gray-500);
    }
</style>
';

ob_start();
?>

<!-- Header Section -->
<div class="mb-4">
    <a href="<?= APP_URL ?>/public/modules/list.php" class="text-muted" style="display: inline-flex; align-items: center; gap: 4px; margin-bottom: 16px;">
        <i class='bx bx-arrow-back'></i> Kembali ke Daftar Modul
    </a>
    
    <div class="flex-between flex-wrap" style="gap: 16px;">
        <div>
            <h1 style="margin-bottom: 8px;"><?= htmlspecialchars($module['title']) ?></h1>
            <div style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap;" class="text-muted text-sm">
                <span><i class='bx bx-folder'></i> <?= htmlspecialchars(ucfirst($module['category'] ?? 'Umum')) ?></span>
                <span><i class='bx bx-user'></i> <?= htmlspecialchars($module['teacher_name']) ?></span>
                <span><i class='bx bx-time-five'></i> <?= formatDate($module['created_at'], 'short') ?></span>
                <span><i class='bx bx-show'></i> <?= number_format($module['view_count']) ?> tayangan</span>
                <span class="<?= difficultyLabel($module['difficulty'])['class'] ?> badge" style="padding: 2px 8px; font-size: 10px;">
                    <?= difficultyLabel($module['difficulty'])['text'] ?>
                </span>
            </div>
        </div>
        
        <?php if ($user['role'] === 'teacher'): ?>
            <div style="display: flex; gap: 8px;">
                <a href="<?= APP_URL ?>/public/modules/edit.php?id=<?= $module['id'] ?>" class="btn btn-outline">
                    <i class='bx bx-edit'></i> Edit Modul
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr; gap: 24px;">
    <!-- Main Content -->
    <div>
        <div class="card mb-4">
            <div class="card-body">
                <?php if ($module['thumbnail']): ?>
                    <img src="<?= thumbnailUrl($module['thumbnail']) ?>" alt="<?= htmlspecialchars($module['title']) ?>" class="module-header-img">
                <?php endif; ?>
                
                <?php if ($module['description']): ?>
                    <div style="padding: 16px 20px; background: var(--bg-secondary); border-radius: var(--radius-md); margin-bottom: 24px; border-left: 3px solid var(--primary-400);">
                        <p style="margin: 0; color: var(--text-secondary); font-size: 15px; line-height: 1.6;"><?= htmlspecialchars($module['description']) ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="module-content">
                    <?= $module['content'] ?> <!-- Rendered HTML Content -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Sidebar -->
    <div>
        <!-- Download Resource -->
        <?php if ($module['file_path']): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h3 style="margin-bottom: 16px; font-size: 16px;">Materi Tambahan</h3>
                <div style="display: flex; align-items: center; gap: 12px; padding: 12px; border: 1px solid var(--border-light); border-radius: var(--radius-md); background: var(--bg-secondary);">
                    <i class='bx bxs-file-pdf text-danger' style="font-size: 32px;"></i>
                    <div style="flex: 1;">
                        <div class="font-medium text-sm">Modul Lengkap.pdf</div>
                        <div class="text-xs text-muted">Materi siap cetak</div>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <a href="<?= APP_URL ?>/public/modules/view.php?id=<?= $module['id'] ?>" target="_blank" class="btn btn-sm btn-outline text-primary" title="Lihat PDF">
                            <i class='bx bx-show'></i> Lihat
                        </a>
                        <a href="<?= APP_URL ?>/public/modules/download.php?id=<?= $module['id'] ?>" class="btn btn-sm btn-primary" title="Unduh PDF">
                            <i class='bx bx-download'></i> Unduh
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Video Tutorials -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 style="font-size: 16px;">Video Tutorial (<?= count($videos) ?>)</h3>
            </div>
            <div class="card-body p-3">
                <?php if (empty($videos)): ?>
                    <p class="text-muted text-sm text-center my-3">Belum ada video tutorial untuk modul ini.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php foreach ($videos as $idx => $v): ?>
                            <a href="<?= APP_URL ?>/public/videos/detail.php?id=<?= $v['id'] ?>" style="text-decoration: none; color: inherit;">
                                <div class="video-card">
                                    <div class="video-thumb">
                                        <?php if ($v['thumbnail']): ?>
                                            <img src="<?= UPLOAD_URL ?>/videos/<?= $v['thumbnail'] ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: var(--radius-sm);">
                                        <?php else: ?>
                                            <i class='bx bx-play-circle text-2xl'></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="font-medium text-sm" style="color: var(--text-primary); margin-bottom: 4px; line-height: 1.3;">
                                            <?= ($idx + 1) . '. ' . htmlspecialchars(truncate($v['title'], 40)) ?>
                                        </div>
                                        <?php if ($v['duration']): ?>
                                            <span class="badge badge-secondary" style="font-size: 9px;"><i class='bx bx-time-five'></i> <?= htmlspecialchars($v['duration']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <?php if ($user['role'] === 'student'): ?>
            <div class="card" style="background: var(--gradient-primary); color: white;">
                <div class="card-body text-center">
                    <i class='bx bx-task' style="font-size: 40px; margin-bottom: 16px;"></i>
                    <h3 style="color: white; font-size: 18px; margin-bottom: 8px;">Uji Pemahaman</h3>
                    <p style="color: rgba(255,255,255,0.8); font-size: 13px; margin-bottom: 16px;">Kerjakan kuis untuk mengetahui sejauh mana Anda mengerti materi ini.</p>
                    <a href="<?= APP_URL ?>/public/quiz/history.php?module_id=<?= $module['id'] ?>" class="btn" style="background: white; color: var(--primary-700); width: 100%;">
                        Lihat Kuis Tersedia
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
