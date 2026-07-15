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
$isPassed  = $result['score'] >= ($result['passing_score'] ?? 70);
$isGameMode = isset($_GET['game']) && $_GET['game'] == '1' && $user['role'] === 'student';

// Grade & stars calculation
$pct = intval($result['score']);
if      ($pct >= 90) { $grade = 'S'; $stars = 3; }
elseif  ($pct >= 80) { $grade = 'A'; $stars = 3; }
elseif  ($pct >= 70) { $grade = 'B'; $stars = 2; }
elseif  ($pct >= 50) { $grade = 'C'; $stars = 1; }
else                 { $grade = 'F'; $stars = 0; }

$pageTitle = ($isGameMode ? '🏆 ' : '') . 'Hasil Kuis: ' . htmlspecialchars($result['quiz_title']);

// Game mode: inject extra styles
$extraCss = $isGameMode ? "
<style>
  .game-result-banner {
    background: linear-gradient(135deg, #1a1a3e 0%, #0d1f3c 50%, #1a0a3a 100%);
    border-radius: 20px; padding: 36px 28px; text-align: center;
    border: 1px solid rgba(108,204,255,0.25); margin-bottom: 24px;
    position: relative; overflow: hidden;
  }
  .game-result-banner::before {
    content:''; position:absolute; inset:0;
    background: radial-gradient(ellipse at 50% 0%, rgba(108,204,255,0.15) 0%, transparent 70%);
    pointer-events:none;
  }
  .grade-badge {
    display: inline-flex; align-items: center; justify-content: center;
    width: 96px; height: 96px; border-radius: 50%;
    background: linear-gradient(135deg, #ffdc00, #ff9900);
    font-size: 48px; font-weight: 900; color: #000;
    box-shadow: 0 8px 32px rgba(255,180,0,0.5);
    margin-bottom: 16px; font-family: 'Nunito', sans-serif;
    animation: gradeIn 0.7s cubic-bezier(0.34,1.56,0.64,1);
  }
  @keyframes gradeIn { 0%{transform:scale(0) rotate(-15deg)} 100%{transform:scale(1) rotate(0)} }
  .stars-row { font-size: 36px; letter-spacing: 6px; margin: 12px 0 20px; }
  .score-big {
    font-size: 72px; font-weight: 900; line-height:1; color:#fff;
    text-shadow: 0 0 40px rgba(108,204,255,0.4);
    font-family: 'Nunito', sans-serif;
  }
  .score-label { font-size: 14px; color: rgba(255,255,255,0.5); font-weight: 600; margin-top: 4px; }
  .game-stats-grid {
    display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin: 20px 0;
  }
  .game-stat {
    background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.12);
    border-radius: 14px; padding: 14px 20px; min-width: 90px;
  }
  .game-stat-val { font-size: 26px; font-weight: 900; color: #fff; font-family:'Nunito',sans-serif; }
  .game-stat-lbl { font-size: 12px; color: rgba(255,255,255,0.5); font-weight:600; margin-top:3px; }
  .result-card-game {
    border-left: 4px solid; border-radius: 12px;
    overflow: hidden; margin-bottom: 16px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
  }
  .result-card-game.correct { border-color: #22c55e; background: rgba(34,197,94,0.05); }
  .result-card-game.wrong   { border-color: #ef4444; background: rgba(239,68,68,0.05); }
  @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@700;800;900&display=swap');
</style>
" : "";

ob_start();
?>

<?php if ($isGameMode): ?>
<!-- ═══════════════════════════════════════ -->
<!--  GAME MODE RESULT BANNER               -->
<!-- ═══════════════════════════════════════ -->
<div class="game-result-banner">
  <div class="grade-badge"><?= $grade ?></div>
  <div class="stars-row">
    <?= str_repeat('⭐', $stars) . str_repeat('☆', 3 - $stars) ?>
  </div>
  <div class="score-big"><?= number_format($result['score'], 0) ?></div>
  <div class="score-label"><?= $isPassed ? '🎉 LULUS — Kerja bagus!' : '💪 Belum lulus — Ayo coba lagi!' ?></div>
  <div class="game-stats-grid" style="margin-top:24px;">
    <div class="game-stat">
      <div class="game-stat-val" style="color:#22c55e;"><?= $result['correct_answers'] ?></div>
      <div class="game-stat-lbl">Benar</div>
    </div>
    <div class="game-stat">
      <div class="game-stat-val" style="color:#ef4444;"><?= $result['wrong_answers'] ?? ($result['total_questions'] - $result['correct_answers']) ?></div>
      <div class="game-stat-lbl">Salah</div>
    </div>
    <div class="game-stat">
      <div class="game-stat-val"><?= $result['total_questions'] ?></div>
      <div class="game-stat-lbl">Total Soal</div>
    </div>
    <div class="game-stat">
      <div class="game-stat-val" style="color:#ffdc00;"><?= number_format($result['score'], 0) ?>%</div>
      <div class="game-stat-lbl">Akurasi</div>
    </div>
  </div>
  <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap; margin-top:8px;">
    <a href="<?= APP_URL ?>/public/quiz/game.php?id=<?= $result['quiz_id'] ?>" class="btn btn-primary" style="background:linear-gradient(135deg,#6cf,#38bdf8);border:none;font-weight:800;">
      🎮 Main Lagi
    </a>
    <a href="<?= APP_URL ?>/public/quiz/history.php" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,0.3);">
      ← Kembali ke Kuis
    </a>
    <?php if ($result['module_id']): ?>
    <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $result['module_id'] ?>" class="btn btn-outline" style="color:#ffdc00;border-color:#ffdc00;">
      📚 Pelajari Ulang
    </a>
    <?php endif; ?>
  </div>
</div>
<?php else: ?>
<!-- NORMAL SCORE CARD -->
<div class="mb-4 text-center">
    <h2>Ringkasan Hasil Evaluasi</h2>
    <p class="text-muted"><?= htmlspecialchars($result['quiz_title']) ?></p>
</div>
<?php endif; ?>

<div class="grid" style="grid-template-columns: <?= $isGameMode ? '1fr' : '1fr 2fr' ?>; gap: 24px;">
<?php if (!$isGameMode): ?>
    <!-- Score Card (normal mode) -->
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
<?php endif; ?>
    
    <!-- Answer Review -->
    <div class="flex-col gap-4">
        <h3>Pembahasan Soal</h3>
        
        <?php foreach ($questions as $index => $q): 
            $questionType = $q['question_type'] ?? 'multiple_choice';
            $questionData = json_decode($q['question_data'] ?? '', true);
            // Find user's answer
            $userAnsData = null;
            foreach ($answersData as $ans) {
                if ($ans['question_id'] == $q['id']) {
                    $userAnsData = $ans; break;
                }
            }
            $userAns = $userAnsData ? $userAnsData['user_answer'] : null;
            $isCorrect = $userAnsData ? $userAnsData['is_correct'] : false;
            
            // Get correct answers
            if ($questionType === 'multi_select') {
                $correctAnswers = explode(',', $q['correct_answer']);
                $correctAnswers = array_map('strtoupper', array_filter($correctAnswers));
            } else {
                $correctAnswers = [$q['correct_answer']];
            }
            
            // Get user answers
            $userAnswers = [];
            if ($userAns) {
                if ($questionType === 'drag_and_drop' || $questionType === 'categorize' || $questionType === 'match') {
                    // Parse JSON-based answers
                    if (is_string($userAns)) {
                        $userAnswers = json_decode($userAns, true);
                    } else {
                        $userAnswers = $userAns;
                    }
                } else {
                    $userAnswers = explode(',', $userAns);
                    $userAnswers = array_map('strtoupper', array_filter($userAnswers));
                }
            }
        ?>
            <div class="card" style="border-left: 4px solid <?= $isCorrect ? 'var(--success)' : 'var(--danger)'; ?>;">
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
                    <?php if (!empty($q['question_image'])): ?>
                        <div style="margin-bottom: 16px;">
                            <img src="<?= htmlspecialchars($q['question_image']) ?>" alt="Gambar Pertanyaan" style="max-width: 100%; border-radius: var(--radius-md);">
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($questionType === 'drag_and_drop'): ?>
                        <!-- Drag and Drop Results -->
                        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div>
                                <h5 class="mb-2">Pasangan Benar:</h5>
                                <div class="flex-col gap-2">
                                    <?php if (is_array($questionData)): ?>
                                        <?php foreach ($questionData as $pair): ?>
                                            <div class="p-2 rounded" style="background: rgba(16, 185, 129, 0.1); border: 1px solid var(--success);">
                                                <?php if (!empty($pair['image'])): ?>
                                                    <img src="<?= htmlspecialchars($pair['image']) ?>" alt="" style="max-width: 100px; max-height: 100px;">
                                                <?php endif; ?>
                                                <span class="ml-2 font-medium"><?= htmlspecialchars($pair['answer'] ?? '') ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($questionType === 'categorize'): ?>
                        <!-- Categorize Results -->
                        <?php
                            $catData = is_array($questionData) ? $questionData : [];
                            $categories = $catData['categories'] ?? [];
                            $catItems = $catData['items'] ?? [];
                        ?>
                        <div class="flex-col gap-2" style="margin-bottom: 16px;">
                            <?php foreach ($catItems as $itemIdx => $item):
                                $expectedCat = isset($item['category']) ? (string)$item['category'] : null;
                                $givenCat = isset($userAnswers[$itemIdx]) ? (string)$userAnswers[$itemIdx] : null;
                                $itemCorrect = ($expectedCat !== null && $givenCat !== null && $expectedCat === $givenCat);
                                $expectedName = ($expectedCat !== null && isset($categories[$expectedCat])) ? $categories[$expectedCat] : '-';
                                $givenName = ($givenCat !== null && isset($categories[$givenCat])) ? $categories[$givenCat] : 'Tidak dijawab';
                            ?>
                                <div style="padding: 10px 16px; border: 1px solid <?= $itemCorrect ? 'var(--success)' : 'var(--danger)' ?>; border-radius: var(--radius-sm); background: <?= $itemCorrect ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)' ?>;">
                                    <div style="font-weight:600;"><?= htmlspecialchars($item['text'] ?? '') ?></div>
                                    <div class="text-sm">Jawaban Anda: <?= htmlspecialchars($givenName) ?></div>
                                    <?php if (!$itemCorrect): ?>
                                        <div class="text-sm text-success">Jawaban Benar: <?= htmlspecialchars($expectedName) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($questionType === 'match'): ?>
                        <!-- Match Results -->
                        <?php
                            $matchData = is_array($questionData) ? $questionData : [];
                            $matchLeft = $matchData['left'] ?? [];
                            $matchRight = $matchData['right'] ?? [];
                        ?>
                        <div class="flex-col gap-2" style="margin-bottom: 16px;">
                            <?php foreach ($matchLeft as $leftIdx => $leftVal):
                                $givenIdx = isset($userAnswers[$leftIdx]) ? (string)$userAnswers[$leftIdx] : null;
                                $itemCorrect = ($givenIdx !== null && $givenIdx === (string)$leftIdx);
                                $givenText = ($givenIdx !== null && isset($matchRight[$givenIdx])) ? $matchRight[$givenIdx] : 'Tidak dijawab';
                            ?>
                                <div style="padding: 10px 16px; border: 1px solid <?= $itemCorrect ? 'var(--success)' : 'var(--danger)' ?>; border-radius: var(--radius-sm); background: <?= $itemCorrect ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)' ?>;">
                                    <div style="font-weight:600;"><?= htmlspecialchars($leftVal) ?></div>
                                    <div class="text-sm">Jawaban Anda: <?= htmlspecialchars($givenText) ?></div>
                                    <?php if (!$itemCorrect): ?>
                                        <div class="text-sm text-success">Jawaban Benar: <?= htmlspecialchars($matchRight[$leftIdx] ?? '') ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <!-- Regular Options -->
                        <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 16px;">
                            <?php 
                            if ($questionType === 'true_false') {
                                $opts = ['A' => ['text' => 'Benar', 'image' => null], 'B' => ['text' => 'Salah', 'image' => null]];
                            } else {
                                $opts = [
                                    'A' => ['text' => $q['option_a'], 'image' => $q['option_a_image'] ?? null],
                                    'B' => ['text' => $q['option_b'], 'image' => $q['option_b_image'] ?? null],
                                    'C' => ['text' => $q['option_c'], 'image' => $q['option_c_image'] ?? null],
                                    'D' => ['text' => $q['option_d'], 'image' => $q['option_d_image'] ?? null]
                                ];
                            }
                            foreach ($opts as $l => $opt): 
                                if (empty($opt['text']) && empty($opt['image'])) continue;
                                $isOptCorrect = in_array($l, $correctAnswers);
                                $isOptUser = in_array($l, $userAnswers);
                                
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
                                } elseif ($isOptUser && $isOptCorrect) {
                                    $label = '<span class="text-xs font-bold text-success ml-2">(Jawaban Anda)</span>';
                                }
                            ?>
                                <div style="padding: 10px 16px; border: 1px solid <?= $border ?>; border-radius: var(--radius-sm); background: <?= $bg ?>; display: flex; align-items: center; justify-content: space-between;">
                                    <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                                        <span style="font-weight: 600; width: 24px;"><?= $l ?>.</span>
                                        <?php if (!empty($opt['image'])): ?>
                                            <img src="<?= htmlspecialchars($opt['image']) ?>" alt="" style="max-width: 80px; max-height: 80px; border-radius: var(--radius-sm);">
                                        <?php endif; ?>
                                        <?php if (!empty($opt['text'])): ?>
                                            <span><?= htmlspecialchars($opt['text']) ?></span>
                                        <?php endif; ?>
                                        <?= $label ?>
                                    </div>
                                    <?= $icon ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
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
