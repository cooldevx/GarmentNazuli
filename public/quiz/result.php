<?php
/**
 * Quiz Result Detail
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/QuizResult.php';
require_once APP_PATH . '/models/Quiz.php';
require_once APP_PATH . '/models/Question.php';

AuthMiddleware::check();
$user = currentUser();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$result = QuizResult::getWithDetails($id);

if (!$result) {
    setFlash('danger', 'Hasil kuis tidak ditemukan.');
    redirect('/public/quiz/history.php');
}

// Security: Student can only see their own, Teacher/Admin can see all
if ($user['role'] === 'student' && $result['user_id'] !== $user['id']) {
    setFlash('danger', 'Anda tidak memiliki akses ke halaman ini.');
    redirect('/public/quiz/history.php');
}

// Decode answers_data (handle double-encoded JSON for old data)
$answersData = $result['answers_data'];
if (is_string($answersData)) {
    $decoded = json_decode($answersData, true);
    if (is_array($decoded)) {
        $answersData = $decoded;
        // If it's still a string (double encoded), decode again
        if (is_string($answersData)) {
            $answersData = json_decode($answersData, true);
        }
    }
}
if (!is_array($answersData)) {
    $answersData = [];
}
$questions = Question::byQuiz($result['quiz_id']);
$isPassed = $result['score'] >= 70;

$pageTitle = 'Hasil Kuis: ' . htmlspecialchars($result['quiz_title']);

ob_start();
?>

<div class="mb-4 text-center">
    <h2>Ringkasan Hasil Evaluasi</h2>
    <p class="text-muted"><?= htmlspecialchars($result['quiz_title']) ?></p>
</div>

<div class="grid" style="grid-template-columns: 1fr 2fr; gap: 24px;">
    <!-- Score Card -->
    <div>
        <div class="card text-center" style="position: sticky; top: 100px;">
            <div class="card-body py-5">
                <?php if ($isPassed): ?>
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: var(--success); color: white; display: flex; align-items: center; justify-content: center; font-size: 50px; margin: 0 auto 20px; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4);">
                        <i class='bx bx-check'></i>
                    </div>
                    <h3 class="text-success mb-2">Selamat, Anda Lulus!</h3>
                <?php else: ?>
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: var(--danger); color: white; display: flex; align-items: center; justify-content: center; font-size: 50px; margin: 0 auto 20px; box-shadow: 0 10px 25px rgba(239, 68, 68, 0.4);">
                        <i class='bx bx-x'></i>
                    </div>
                    <h3 class="text-danger mb-2">Belum Lulus</h3>
                    <p class="text-sm text-muted">Ayo pelajari materinya lagi.</p>
                <?php endif; ?>
                
                <div style="font-size: 64px; font-weight: 800; line-height: 1; margin: 20px 0; color: var(--text-primary);">
                    <?= number_format($result['score'], 0) ?>
                </div>
                
                <div class="grid grid-2 text-left" style="gap: 12px; background: var(--bg-secondary); padding: 16px; border-radius: var(--radius-md); margin-bottom: 24px;">
                    <div>
                        <div class="text-xs text-muted">Total Soal</div>
                        <div class="font-bold"><?= $result['total_questions'] ?></div>
                    </div>
                    <div>
                        <div class="text-xs text-muted">Benar</div>
                        <div class="font-bold text-success"><?= $result['correct_answers'] ?></div>
                    </div>
                    <div>
                        <div class="text-xs text-muted">Salah</div>
                        <div class="font-bold text-danger"><?= $result['total_questions'] - $result['correct_answers'] ?></div>
                    </div>
                    <div>
                        <div class="text-xs text-muted">Dikerjakan Pada</div>
                        <div class="font-bold text-sm"><?= date('d M Y H:i', strtotime($result['completed_at'])) ?></div>
                    </div>
                </div>
                
                <?php if ($user['role'] === 'student'): ?>
                    <a href="<?= APP_URL ?>/public/quiz/history.php" class="btn btn-outline btn-block mb-2">Kembali ke Daftar Kuis</a>
                    <?php if ($result['module_id']): ?>
                        <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $result['module_id'] ?>" class="btn btn-primary btn-block">Pelajari Ulang Modul</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?= APP_URL ?>/public/reports/student-progress.php" class="btn btn-outline btn-block">Kembali ke Laporan</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Answer Review -->
    <div class="flex-col gap-4">
        <h3>Pembahasan Soal</h3>
        
        <?php foreach ($questions as $index => $q): 
            // Find user's answer
            $userAnsData = null;
            foreach ($answersData as $ans) {
                if ($ans['question_id'] == $q['id']) {
                    $userAnsData = $ans; break;
                }
            }
            $userAns = $userAnsData ? $userAnsData['user_answer'] : null;
            $isCorrect = $userAnsData ? $userAnsData['is_correct'] : false;
        ?>
        <div class="card" style="border-left: 4px solid <?= $isCorrect ? 'var(--success)' : 'var(--danger)' ?>;">
            <div class="card-body">
                <div class="flex-between mb-3">
                    <span class="font-bold">Soal <?= $index + 1 ?></span>
                    <?php if ($isCorrect): ?>
                        <span class="badge badge-success"><i class='bx bx-check'></i> Benar</span>
                    <?php else: ?>
                        <span class="badge badge-danger"><i class='bx bx-x'></i> Salah</span>
                    <?php endif; ?>
                </div>
                
                <p class="font-medium mb-3"><?= htmlspecialchars($q['question_text']) ?></p>
                
                <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 16px;">
                    <?php 
                    $opts = ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']];
                    foreach ($opts as $l => $t): 
                        $isOptCorrect = ($l === $q['correct_answer']);
                        $isOptUser = ($l === $userAns);
                        
                        $bg = 'var(--bg-secondary)';
                        $border = 'var(--border-light)';
                        $icon = '';
                        $label = '';
                        
                        if ($isOptCorrect) {
                            $bg = 'rgba(16, 185, 129, 0.1)';
                            $border = 'var(--success)';
                            $icon = "<i class='bx bx-check-circle text-success' style='font-size: 18px;'></i>";
                            $label = '<span class="text-xs font-bold text-success ml-2">(Jawaban Benar)</span>';
                        } elseif ($isOptUser && !$isOptCorrect) {
                            $bg = 'rgba(239, 68, 68, 0.1)';
                            $border = 'var(--danger)';
                            $icon = "<i class='bx bx-x-circle text-danger' style='font-size: 18px;'></i>";
                            $label = '<span class="text-xs font-bold text-danger ml-2">(Jawaban Anda)</span>';
                        }
                    ?>
                        <div style="padding: 10px 16px; border: 1px solid <?= $border ?>; border-radius: var(--radius-sm); background: <?= $bg ?>; display: flex; align-items: center; justify-content: space-between;">
                            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                                <span style="font-weight: 600; width: 24px;"><?= $l ?>.</span>
                                <span><?= htmlspecialchars($t) ?></span>
                                <?= $label ?>
                            </div>
                            <?= $icon ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (!$isCorrect && $q['explanation']): ?>
                            <div style="background: rgba(239, 68, 68, 0.05); padding: 16px; border-radius: var(--radius-sm); border: 1px dashed var(--danger);">
                                <div class="text-xs font-bold text-danger mb-2"><i class='bx bx-error-circle'></i> Evaluasi & Penjelasan</div>
                                <div class="text-sm" style="color: var(--text-secondary);"><?= htmlspecialchars($q['explanation']) ?></div>
                            </div>
                        <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
