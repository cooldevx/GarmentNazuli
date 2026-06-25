<?php
/**
 * Student Progress Report for Teachers
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/TeacherMiddleware.php';
require_once APP_PATH . '/controllers/ReportController.php';
require_once APP_PATH . '/models/QuizResult.php';

TeacherMiddleware::check();
$user = currentUser();

$stats = ReportController::getTeacherStats($user['id']);

// Get recent quiz results from students on teacher's quizzes
$recentResults = Database::fetchAll(
    "SELECT qr.*, q.title as quiz_title, u.name as student_name, u.email as student_email
          FROM quiz_results qr
          JOIN quizzes q ON qr.quiz_id = q.id
          JOIN users u ON qr.user_id = u.id
          WHERE q.teacher_id = ?
          ORDER BY qr.completed_at DESC
          LIMIT 20",
    [$user['id']]
);

$pageTitle = 'Laporan Progres Siswa';

ob_start();
?>

<div class="flex-between mb-4">
    <div>
        <h2>Progres Belajar Siswa</h2>
        <p class="text-muted m-0">Pantau performa siswa pada modul dan kuis yang Anda buat.</p>
    </div>
    <button class="btn btn-outline" onclick="window.print()"><i class='bx bx-printer'></i> Cetak</button>
</div>

<!-- Teacher Stats -->
<div class="grid grid-3 mb-4">
    <div class="card" style="background: var(--primary-50); border-color: var(--primary-200);">
        <div class="card-body flex-between">
            <div>
                <div class="text-sm text-primary mb-1 font-medium">Total Siswa Aktif</div>
                <div style="font-size: 28px; font-weight: 700; color: var(--primary-700);">
                    <?= number_format($stats['active_students']) ?>
                </div>
            </div>
            <i class='bx bx-group text-primary' style="font-size: 40px; opacity: 0.5;"></i>
        </div>
    </div>
    
    <div class="card" style="background: var(--success-50); border-color: var(--success-200);">
        <div class="card-body flex-between">
            <div>
                <div class="text-sm text-success mb-1 font-medium">Rata-rata Kelas</div>
                <div style="font-size: 28px; font-weight: 700; color: var(--success-700);">
                    <?= $stats['avg_class_score'] ?>
                </div>
            </div>
            <i class='bx bx-chart text-success' style="font-size: 40px; opacity: 0.5;"></i>
        </div>
    </div>
    
    <div class="card" style="background: var(--warning-50); border-color: var(--warning-200);">
        <div class="card-body flex-between">
            <div>
                <div class="text-sm text-warning mb-1 font-medium">Modul Terpopuler</div>
                <div style="font-size: 16px; font-weight: 700; color: var(--warning-700); line-height: 1.3;">
                    <?= !empty($stats['top_modules']) ? htmlspecialchars(truncate($stats['top_modules'][0]['title'], 30)) : 'Belum ada' ?>
                </div>
            </div>
            <i class='bx bx-star text-warning' style="font-size: 40px; opacity: 0.5;"></i>
        </div>
    </div>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr; gap: 24px;">
    <!-- Recent Quiz Results -->
    <div class="card">
        <div class="card-header">
            <h3>Hasil Kuis Terbaru</h3>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Kuis</th>
                        <th>Nilai</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentResults)): ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada siswa yang mengerjakan kuis Anda.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentResults as $r): ?>
                            <tr>
                                <td>
                                    <div class="font-medium"><?= htmlspecialchars($r['student_name']) ?></div>
                                    <div class="text-xs text-muted"><?= htmlspecialchars($r['student_email']) ?></div>
                                </td>
                                <td><?= htmlspecialchars(truncate($r['quiz_title'], 30)) ?></td>
                                <td>
                                    <?php if ($r['score'] >= 70): ?>
                                        <span class="badge badge-success"><?= number_format($r['score'], 0) ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-danger"><?= number_format($r['score'], 0) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-xs"><?= date('d M Y', strtotime($r['completed_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Top Modules -->
    <div class="card">
        <div class="card-header">
            <h3>Modul Paling Sering Dibaca</h3>
        </div>
        <div class="card-body p-0">
            <?php if (empty($stats['top_modules'])): ?>
                <p class="text-center text-muted py-3 m-0">Belum ada data tampilan modul.</p>
            <?php else: ?>
                <ul style="list-style: none; margin: 0; padding: 0;">
                    <?php foreach ($stats['top_modules'] as $idx => $m): ?>
                        <li style="padding: 12px 16px; border-bottom: 1px solid var(--border-light); display: flex; gap: 12px; align-items: center;">
                            <div style="font-weight: 800; color: var(--gray-400); font-size: 18px; width: 20px; text-align: center;">
                                <?= $idx + 1 ?>
                            </div>
                            <div style="flex: 1;">
                                <div class="font-medium text-sm"><?= htmlspecialchars($m['title']) ?></div>
                                <div class="text-xs text-muted"><i class='bx bx-show'></i> <?= number_format($m['view_count']) ?> kali dibaca</div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
