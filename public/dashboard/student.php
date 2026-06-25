<?php
/**
 * Student Dashboard
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/StudentMiddleware.php';
require_once APP_PATH . '/models/User.php';
require_once APP_PATH . '/models/Module.php';
require_once APP_PATH . '/models/QuizResult.php';
require_once APP_PATH . '/models/LearningHistory.php';
require_once APP_PATH . '/models/PatternPractice.php';

StudentMiddleware::check();

$user = currentUser();
$pageTitle = 'Dashboard Pembelajaran';

// Get student data
$streakData = User::getStreak($user['id']);
$totalStudyTime = LearningHistory::getTotalStudyTime($user['id']);

// Format study time
$hours = floor($totalStudyTime / 3600);
$minutes = floor(($totalStudyTime % 3600) / 60);
$timeStr = $hours > 0 ? "{$hours}j {$minutes}m" : "{$minutes} menit";

$quizCount = QuizResult::getTotalQuizzesTaken($user['id']);
$avgScore = QuizResult::getAverageScore($user['id']);

$practiceCount = PatternPractice::count($user['id']);

// Get modules
$recentModules = Module::all(true, 4);

// Get recent activity
$recentHistory = LearningHistory::byUser($user['id'], 5);

ob_start();
?>

<!-- Welcome Banner with Streak -->
<div class="card mb-4" style="background: var(--gradient-primary); color: white; border: none; overflow: visible;">
    <div class="card-body" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 24px;">
        <div style="flex: 1; min-width: 250px;">
            <h2 style="color: white; margin-bottom: 8px;">Halo, <?= htmlspecialchars($user['name']) ?>! 👋</h2>
            <p style="color: rgba(255,255,255,0.9); margin: 0; font-size: 16px;">Selamat datang kembali di kelas tata busana. Mari kita lanjutkan belajar hari ini!</p>
        </div>
        
        <div style="background: rgba(0,0,0,0.2); backdrop-filter: blur(5px); padding: 16px 24px; border-radius: var(--radius-lg); display: flex; align-items: center; gap: 20px;">
            <div style="text-align: center;">
                <i class='bx bxs-flame' style="font-size: 32px; color: #F59E0B; text-shadow: 0 0 10px rgba(245, 158, 11, 0.5); animation: flicker 2s infinite;"></i>
            </div>
            <div>
                <div style="font-size: 13px; color: rgba(255,255,255,0.7); text-transform: uppercase; letter-spacing: 1px;">Streak Belajar</div>
                <div style="font-size: 28px; font-weight: 800; line-height: 1.2;"><?= $streakData['streak_count'] ?? 0 ?> Hari</div>
            </div>
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div class="grid grid-4 mb-4">
    <div class="stat-card">
        <div class="stat-icon purple"><i class='bx bx-book-reader'></i></div>
        <div class="stat-value"><?= $timeStr ?></div>
        <div class="stat-label">Total Waktu Belajar</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon blue"><i class='bx bx-task'></i></div>
        <div class="stat-value"><?= number_format($quizCount) ?></div>
        <div class="stat-label">Kuis Dikerjakan</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon green"><i class='bx bx-check-shield'></i></div>
        <div class="stat-value"><?= number_format($avgScore, 1) ?></div>
        <div class="stat-label">Rata-rata Nilai</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon orange"><i class='bx bx-pen'></i></div>
        <div class="stat-value"><?= number_format($practiceCount) ?></div>
        <div class="stat-label">Latihan Pola</div>
    </div>
</div>

<div class="grid grid-3">
    <!-- Explore Modules (Span 2 cols) -->
    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <h3>Modul Terbaru</h3>
            <a href="<?= APP_URL ?>/public/modules/list.php" class="btn btn-sm btn-outline">Lihat Semua Modul</a>
        </div>
        <div class="card-body">
            <div class="grid grid-2" style="gap: 20px;">
                <?php foreach ($recentModules as $m): ?>
                <div class="card" style="box-shadow: none; border-color: var(--border-light);">
                    <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $m['id'] ?>" style="display: block; height: 120px; background: var(--gray-100); position: relative; text-decoration: none;">
                        <img src="<?= thumbnailUrl($m['thumbnail']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <span class="badge badge-primary" style="position: absolute; top: 10px; right: 10px; backdrop-filter: blur(4px); background: rgba(255,255,255,0.9);">
                            <?= htmlspecialchars($m['category'] ?? 'Umum') ?>
                        </span>
                    </a>
                    <div class="card-body" style="padding: 16px;">
                        <h4 style="margin-bottom: 8px; font-size: 16px; line-height: 1.4;">
                            <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $m['id'] ?>" style="color: var(--text-primary); text-decoration: none;">
                                <?= htmlspecialchars(truncate($m['title'], 50)) ?>
                            </a>
                        </h4>
                        <div class="flex-between text-sm text-muted">
                            <span class="<?= difficultyLabel($m['difficulty'])['class'] ?> badge" style="padding: 2px 8px; font-size: 10px;">
                                <?= difficultyLabel($m['difficulty'])['text'] ?>
                            </span>
                            <span><i class='bx bx-user'></i> <?= htmlspecialchars($m['teacher_name']) ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Right Sidebar (Span 1 col) -->
    <div class="flex-col gap-4">
        <!-- Interactive Tools -->
        <div class="card">
            <div class="card-header">
                <h3>Alat Praktik</h3>
            </div>
            <div class="card-body flex-col gap-3">
                <a href="<?= APP_URL ?>/public/pattern/calculator.php" class="btn btn-secondary flex-between" style="padding: 16px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div class="stat-icon purple" style="width: 40px; height: 40px; margin: 0; font-size: 20px;">
                            <i class='bx bx-ruler'></i>
                        </div>
                        <div style="text-align: left;">
                            <div class="font-semibold text-primary">Kalkulator Pola</div>
                            <div class="text-sm text-muted" style="font-weight: normal;">Hitung ukuran otomatis</div>
                        </div>
                    </div>
                    <i class='bx bx-chevron-right text-xl text-muted'></i>
                </a>
                
                <a href="<?= APP_URL ?>/public/pattern/practice.php" class="btn btn-secondary flex-between" style="padding: 16px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div class="stat-icon orange" style="width: 40px; height: 40px; margin: 0; font-size: 20px;">
                            <i class='bx bx-pen'></i>
                        </div>
                        <div style="text-align: left;">
                            <div class="font-semibold text-primary">Kanvas Gambar</div>
                            <div class="text-sm text-muted" style="font-weight: normal;">Latihan desain pola</div>
                        </div>
                    </div>
                    <i class='bx bx-chevron-right text-xl text-muted'></i>
                </a>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="card">
            <div class="card-header">
                <h3>Riwayat Terakhir</h3>
            </div>
            <div class="card-body" style="padding: 16px;">
                <?php if (empty($recentHistory)): ?>
                    <p class="text-center text-muted m-0 py-3">Belum ada aktivitas.</p>
                <?php else: ?>
                    <ul style="list-style: none; margin: 0; padding: 0;">
                        <?php foreach ($recentHistory as $idx => $h): ?>
                        <li style="display: flex; gap: 12px; margin-bottom: <?= $idx === count($recentHistory) - 1 ? '0' : '16px' ?>;">
                            <?php
                            $icon = 'bx-circle';
                            $color = 'var(--text-muted)';
                            $text = '';
                            
                            switch($h['action_type']) {
                                case 'view_module': 
                                    $icon = 'bx-book-open'; $color = 'var(--primary-500)';
                                    $text = 'Membaca modul ' . htmlspecialchars($h['module_title'] ?? '');
                                    break;
                                case 'watch_video': 
                                    $icon = 'bx-play-circle'; $color = 'var(--danger)';
                                    $text = 'Menonton video tutorial';
                                    break;
                                case 'take_quiz': 
                                    $icon = 'bx-task'; $color = 'var(--warning)';
                                    $text = 'Mengerjakan kuis';
                                    break;
                                case 'practice_pattern': 
                                    $icon = 'bx-pen'; $color = 'var(--success)';
                                    $text = 'Latihan menggambar pola';
                                    break;
                                default:
                                    $icon = 'bx-log-in'; $color = 'var(--info)';
                                    $text = 'Login ke sistem';
                            }
                            ?>
                            <div style="color: <?= $color ?>; font-size: 20px; padding-top: 2px;">
                                <i class='bx <?= $icon ?>'></i>
                            </div>
                            <div>
                                <div style="font-size: 13px; color: var(--text-primary); line-height: 1.3; margin-bottom: 2px;">
                                    <?= $text ?>
                                </div>
                                <div style="font-size: 11px; color: var(--text-tertiary);">
                                    <?= timeAgo($h['accessed_at']) ?>
                                </div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
