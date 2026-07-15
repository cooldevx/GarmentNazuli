<?php
/**
 * Export Quiz Results to CSV/Excel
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

if ($user['role'] === 'teacher' && $quiz['teacher_id'] != $user['id']) {
    setFlash('danger', 'Anda tidak memiliki izin untuk mengekspor kuis ini.');
    redirect('/public/quiz/manage.php');
}

$results = QuizResult::byQuiz($quizId);

// Set headers for Excel download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="hasil_kuis_' . preg_replace('/[^A-Za-z0-9_-]/', '_', strtolower($quiz['title'])) . '_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fwrite($output, "\xEF\xBB\xBF");

// Headers
fputcsv($output, [
    'No',
    'Nama Siswa',
    'Percobaan',
    'Skor',
    'Soal Benar',
    'Soal Salah',
    'Waktu Pengerjaan (detik)',
    'Tanggal Pengerjaan'
]);

// Data
$no = 1;
foreach ($results as $r) {
    fputcsv($output, [
        $no++,
        $r['student_name'],
        $r['attempt_number'],
        $r['score'],
        $r['correct_answers'],
        $r['wrong_answers'],
        $r['time_spent'],
        date('Y-m-d H:i:s', strtotime($r['completed_at']))
    ]);
}

fclose($output);
exit;
?>
