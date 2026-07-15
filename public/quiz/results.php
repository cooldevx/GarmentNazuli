<?php
/**
 * Quiz Results Page - for Teachers & Admins
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/Quiz.php';
require_once APP_PATH . '/models/QuizResult.php';

AuthMiddleware::check();
$user = currentUser();

if ($user['role'] !== 'teacher') {
    setFlash('danger', 'Anda tidak memiliki izin untuk mengakses halaman ini.');
    redirect('/public/dashboard/student.php');
}

$quizId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$quiz = Quiz::find($quizId);

if (!$quiz) {
    setFlash('danger', 'Kuis tidak ditemukan.');
    redirect('/public/quiz/manage.php');
}

// Check teacher access
if ($user['role'] === 'teacher' && $quiz['teacher_id'] != $user['id']) {
    setFlash('danger', 'Anda tidak memiliki izin untuk melihat hasil kuis ini.');
    redirect('/public/quiz/manage.php');
}

$results = QuizResult::byQuiz($quizId);

$pageTitle = 'Hasil Kuis: ' . $quiz['title'];
ob_start();
?>

<div class="mb-6">
    <a href="<?= APP_URL ?>/public/quiz/manage.php" class="btn btn-secondary btn-sm mb-4">
        <i class='bx bx-arrow-left'></i> Kembali ke Daftar Kuis
    </a>
    <div class="flex-between">
        <div>
            <h2 class="text-2xl font-bold"><?= htmlspecialchars($quiz['title']) ?></h2>
            <p class="text-muted">Total <?= count($results) ?> pengiriman jawaban</p>
        </div>
        <a href="<?= APP_URL ?>/public/quiz/export.php?id=<?= $quiz['id'] ?>" class="btn btn-primary">
            <i class='bx bx-download'></i> Export Excel
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0 overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr>
                    <th class="text-left p-4 border-b border-gray-200">Nama Siswa</th>
                    <th class="text-left p-4 border-b border-gray-200">Percobaan</th>
                    <th class="text-left p-4 border-b border-gray-200">Skor</th>
                    <th class="text-left p-4 border-b border-gray-200">Soal Benar</th>
                    <th class="text-left p-4 border-b border-gray-200">Waktu Pengerjaan</th>
                    <th class="text-left p-4 border-b border-gray-200">Tanggal</th>
                    <th class="text-left p-4 border-b border-gray-200">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($results)): ?>
                    <tr>
                        <td colspan="7" class="text-center p-8 text-muted">
                            Belum ada hasil pengerjaan kuis.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($results as $r): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="p-4 border-b border-gray-100"><?= htmlspecialchars($r['student_name']) ?></td>
                            <td class="p-4 border-b border-gray-100"><?= $r['attempt_number'] ?></td>
                            <td class="p-4 border-b border-gray-100">
                                <span class="px-3 py-1 rounded-full text-sm font-medium <?= $r['score'] >= $quiz['passing_score'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                    <?= number_format($r['score'], 1) ?>%
                                </span>
                            </td>
                            <td class="p-4 border-b border-gray-100"><?= $r['correct_answers'] ?>/<?= $r['total_questions'] ?></td>
                            <td class="p-4 border-b border-gray-100"><?= $r['time_spent'] ?> detik</td>
                            <td class="p-4 border-b border-gray-100"><?= date('d-m-Y H:i', strtotime($r['completed_at'])) ?></td>
                            <td class="p-4 border-b border-gray-100">
                                <a href="<?= APP_URL ?>/public/quiz/result.php?id=<?= $r['id'] ?>" class="text-blue-500 hover:text-blue-700">
                                    <i class='bx bx-show'></i> Lihat
                                </a>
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
