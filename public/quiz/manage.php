<?php
/**
 * Teacher/Admin Quiz Management
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/TeacherMiddleware.php';
require_once APP_PATH . '/models/Quiz.php';

TeacherMiddleware::check();
$user = currentUser();

// Delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id']);
    $quiz = Quiz::find($id);
    if ($quiz && ($quiz['teacher_id'] === $user['id'])) {
        Quiz::delete($id);
        setFlash('success', 'Kuis berhasil dihapus.');
    }
    redirect('/public/quiz/manage.php');
}

// Get quizzes
$query = "SELECT q.*, m.title as module_title, 
          (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count,
          (SELECT COUNT(*) FROM quiz_results WHERE quiz_id = q.id) as attempt_count
          FROM quizzes q 
          LEFT JOIN modules m ON q.module_id = m.id";

$quizzes = Database::fetchAll($query . " WHERE q.teacher_id = ? ORDER BY q.created_at DESC", [$user['id']]);

$pageTitle = 'Kelola Kuis';

ob_start();
?>

<div class="flex-between mb-4">
    <h2>Kelola Kuis & Evaluasi</h2>
    <a href="<?= APP_URL ?>/public/quiz/create.php" class="btn btn-primary">
        <i class='bx bx-plus'></i> Buat Kuis Baru
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Judul Kuis</th>
                    <th>Terkait Modul</th>
                    <th class="text-center">Soal</th>
                    <th class="text-center">Dikerjakan</th>
                    <th>Status</th>
                    <th style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($quizzes)): ?>
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted">Belum ada kuis. Klik tombol Buat Kuis Baru.</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($quizzes as $q): ?>
                    <tr>
                        <td>
                            <div class="font-medium" style="color: var(--text-primary);"><?= htmlspecialchars($q['title']) ?></div>
                            <div class="text-xs text-muted">
                                <?= $q['time_limit'] ? '<i class="bx bx-timer"></i> ' . $q['time_limit'] . ' Menit' : 'Tanpa batas waktu' ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($q['module_title']): ?>
                                <span class="text-sm"><?= htmlspecialchars(truncate($q['module_title'], 30)) ?></span>
                            <?php else: ?>
                                <span class="text-muted text-sm">- Umum -</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge badge-secondary"><?= $q['question_count'] ?></span>
                        </td>
                        <td class="text-center">
                            <?= number_format($q['attempt_count']) ?> x
                        </td>
                        <td>
                            <?php if ($q['is_published']): ?>
                                <span class="badge badge-success">Rilis</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Draft</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <?php if ($q['question_count'] > 0): ?>
                                    <a href="<?= APP_URL ?>/public/quiz/game.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline" title="Preview Mini Game" style="color: #38bdf8; border-color: #38bdf8;" target="_blank">
                                        🎮
                                    </a>
                                <?php endif; ?>
                                <?php if ($q['attempt_count'] > 0): ?>
                                    <a href="<?= APP_URL ?>/public/quiz/results.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline text-green-600" title="Lihat Hasil">
                                        <i class='bx bx-bar-chart'></i>
                                    </a>
                                <?php endif; ?>
                                <a href="<?= APP_URL ?>/public/quiz/edit.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline text-primary" title="Edit">
                                    <i class='bx bx-edit'></i>
                                </a>
                                <form action="" method="POST" style="margin: 0;" onsubmit="return confirm('Hapus kuis ini beserta semua pertanyaan dan riwayat nilainya?')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $q['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-ghost text-danger" title="Hapus">
                                        <i class='bx bx-trash'></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
