<?php
/**
 * Teacher Dashboard
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/TeacherMiddleware.php';
require_once APP_PATH . '/models/Module.php';
require_once APP_PATH . '/models/Quiz.php';
require_once APP_PATH . '/models/LearningHistory.php';

TeacherMiddleware::check();

$user = currentUser();
$pageTitle = 'Dashboard Guru';

// Get teacher specific statistics
$teacherModules = Module::byTeacher($user['id']);
$totalModules = count($teacherModules);
$publishedModules = count(array_filter($teacherModules, function($m) { return $m['is_published'] == 1; }));

$teacherQuizzes = Quiz::byTeacher($user['id']);
$totalQuizzes = count($teacherQuizzes);

// Get total views across all teacher's modules
$totalViews = 0;
foreach ($teacherModules as $m) {
    $totalViews += $m['view_count'];
}

// Get recent active students
$activeStudents = LearningHistory::getActiveStudents(7);
$activeStudentsCount = count($activeStudents);

ob_start();
?>

<!-- Welcome Banner -->
<div class="card mb-4" style="background: var(--gradient-primary); color: white; border: none;">
    <div class="card-body flex-between">
        <div>
            <h2 style="color: white; margin-bottom: 8px;">Selamat Datang, <?= htmlspecialchars($user['name']) ?>!</h2>
            <p style="color: rgba(255,255,255,0.8); margin: 0;">Pantau materi pembelajaran dan progres siswa Anda di sini.</p>
        </div>
        <div class="hide-mobile">
            <i class='bx bx-book-reader' style="font-size: 64px; opacity: 0.2;"></i>
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div class="grid grid-4 mb-4">
    <div class="stat-card">
        <div class="stat-icon purple"><i class='bx bx-book-open'></i></div>
        <div class="stat-value"><?= number_format($totalModules) ?></div>
        <div class="stat-label">Modul Saya (<?= $publishedModules ?> Rilis)</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon blue"><i class='bx bx-task'></i></div>
        <div class="stat-value"><?= number_format($totalQuizzes) ?></div>
        <div class="stat-label">Kuis Saya</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon green"><i class='bx bx-show'></i></div>
        <div class="stat-value"><?= number_format($totalViews) ?></div>
        <div class="stat-label">Total Dilihat</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon orange"><i class='bx bx-group'></i></div>
        <div class="stat-value"><?= number_format($activeStudentsCount) ?></div>
        <div class="stat-label">Siswa Aktif (7 hari)</div>
    </div>
</div>

<div class="grid grid-2">
    <!-- My Recent Modules -->
    <div class="card">
        <div class="card-header">
            <h3>Modul Terbaru Saya</h3>
            <a href="<?= APP_URL ?>/public/modules/list.php" class="btn btn-sm btn-outline">Kelola Modul</a>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Judul Modul</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Dilihat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($teacherModules)): ?>
                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted">Belum ada modul yang dibuat.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach (array_slice($teacherModules, 0, 5) as $m): ?>
                        <tr>
                            <td class="font-medium" style="color: var(--text-primary);">
                                <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $m['id'] ?>">
                                    <?= htmlspecialchars(truncate($m['title'], 40)) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($m['category'] ?? '-') ?></td>
                            <td>
                                <?php if ($m['is_published']): ?>
                                    <span class="badge badge-success">Rilis</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Draft</span>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format($m['view_count']) ?> x</td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer text-center">
            <a href="<?= APP_URL ?>/public/modules/create.php" class="text-primary font-medium">
                <i class='bx bx-plus-circle'></i> Tambah Modul Baru
            </a>
        </div>
    </div>
    
    <!-- Quick Actions & Info -->
    <div class="flex-col gap-4">
        <div class="card mb-4">
            <div class="card-header">
                <h3>Akses Cepat</h3>
            </div>
            <div class="card-body grid grid-2" style="gap: 16px;">
                <a href="<?= APP_URL ?>/public/quiz/create.php" class="btn btn-secondary" style="height: 80px; flex-direction: column; gap: 8px;">
                    <i class='bx bx-task' style="font-size: 24px; color: var(--primary-600);"></i>
                    Buat Kuis
                </a>
                <a href="<?= APP_URL ?>/public/reports/student-progress.php" class="btn btn-secondary" style="height: 80px; flex-direction: column; gap: 8px;">
                    <i class='bx bx-bar-chart-alt-2' style="font-size: 24px; color: var(--success);"></i>
                    Progres Siswa
                </a>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3>Tips Guru</h3>
            </div>
            <div class="card-body">
                <ul style="list-style-type: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 12px;">
                    <li style="display: flex; gap: 12px;">
                        <i class='bx bx-bulb text-warning text-xl'></i>
                        <p class="text-sm m-0">Gunakan video YouTube untuk mendemonstrasikan teknik menjahit secara visual pada modul Anda.</p>
                    </li>
                    <li style="display: flex; gap: 12px;">
                        <i class='bx bx-bulb text-warning text-xl'></i>
                        <p class="text-sm m-0">Berikan soal kuis dengan berbagai tingkat kesulitan untuk mengukur pemahaman siswa secara menyeluruh.</p>
                    </li>
                    <li style="display: flex; gap: 12px;">
                        <i class='bx bx-bulb text-warning text-xl'></i>
                        <p class="text-sm m-0">Pantau selalu menu Laporan untuk mengetahui modul mana yang paling sering atau jarang diakses siswa.</p>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
