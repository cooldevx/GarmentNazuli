<?php
/**
 * Admin Dashboard
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AdminMiddleware.php';
require_once APP_PATH . '/models/User.php';
require_once APP_PATH . '/models/Module.php';
require_once APP_PATH . '/models/Quiz.php';

AdminMiddleware::check();

$pageTitle = 'Dashboard Admin';

// Get statistics
$stats = [
    'total_users' => User::count(),
    'total_students' => User::count('student'),
    'total_teachers' => User::count('teacher'),
    'total_modules' => Module::count(),
    'published_modules' => Module::count(true),
    'total_quizzes' => Quiz::count()
];

// Get recent users
$recentUsers = User::all(null, 5);

ob_start();
?>

<!-- Welcome Banner -->
<div class="card mb-4" style="background: var(--gradient-primary); color: white; border: none;">
    <div class="card-body flex-between">
        <div>
            <h2 style="color: white; margin-bottom: 8px;">Selamat Datang, <?= htmlspecialchars(currentUser()['name']) ?>!</h2>
            <p style="color: rgba(255,255,255,0.8); margin: 0;">Berikut adalah ringkasan sistem pembelajaran Garment Nazuli hari ini.</p>
        </div>
        <div class="hide-mobile">
            <i class='bx bx-shield-quarter' style="font-size: 64px; opacity: 0.2;"></i>
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div class="grid grid-4 mb-4">
    <div class="stat-card">
        <div class="stat-icon purple"><i class='bx bx-group'></i></div>
        <div class="stat-value"><?= number_format($stats['total_students']) ?></div>
        <div class="stat-label">Total Siswa</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon blue"><i class='bx bx-user-voice'></i></div>
        <div class="stat-value"><?= number_format($stats['total_teachers']) ?></div>
        <div class="stat-label">Total Guru</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon green"><i class='bx bx-book-open'></i></div>
        <div class="stat-value"><?= number_format($stats['total_modules']) ?></div>
        <div class="stat-label">Total Modul (<?= $stats['published_modules'] ?> Rilis)</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon orange"><i class='bx bx-task'></i></div>
        <div class="stat-value"><?= number_format($stats['total_quizzes']) ?></div>
        <div class="stat-label">Total Kuis</div>
    </div>
</div>

<div class="grid grid-2">
    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <h3>Aksi Cepat</h3>
        </div>
        <div class="card-body">
            <div class="grid grid-2" style="gap: 16px;">
                <a href="<?= APP_URL ?>/public/modules/create.php" class="btn btn-primary" style="height: 100px; flex-direction: column; gap: 8px;">
                    <i class='bx bx-plus-circle' style="font-size: 24px;"></i>
                    Tambah Modul Baru
                </a>
                <a href="<?= APP_URL ?>/public/quiz/create.php" class="btn btn-secondary" style="height: 100px; flex-direction: column; gap: 8px;">
                    <i class='bx bx-task' style="font-size: 24px;"></i>
                    Buat Kuis Baru
                </a>
                <a href="<?= APP_URL ?>/public/reports/learning-report.php" class="btn btn-secondary" style="height: 100px; flex-direction: column; gap: 8px;">
                    <i class='bx bx-bar-chart-alt-2' style="font-size: 24px;"></i>
                    Lihat Laporan
                </a>
                <a href="<?= APP_URL ?>/public/settings/index.php" class="btn btn-outline" style="height: 100px; flex-direction: column; gap: 8px;">
                    <i class='bx bx-cog' style="font-size: 24px;"></i>
                    Pengaturan Sistem
                </a>
            </div>
        </div>
    </div>
    
    <!-- Recent Users -->
    <div class="card">
        <div class="card-header">
            <h3>Pengguna Baru Terdaftar</h3>
            <a href="#" class="text-sm">Lihat Semua</a>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Tanggal Terdaftar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentUsers as $u): ?>
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <img src="<?= avatarUrl($u['photo'] ?? null) ?>" alt="Avatar" class="avatar avatar-sm">
                                <div>
                                    <div class="font-semibold" style="color: var(--text-primary);"><?= htmlspecialchars($u['name']) ?></div>
                                    <div class="text-sm text-muted"><?= htmlspecialchars($u['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($u['role'] == 'admin'): ?>
                                <span class="badge badge-danger">Admin</span>
                            <?php elseif ($u['role'] == 'teacher'): ?>
                                <span class="badge badge-primary">Guru</span>
                            <?php else: ?>
                                <span class="badge badge-success">Siswa</span>
                            <?php endif; ?>
                        </td>
                        <td><?= timeAgo($u['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
