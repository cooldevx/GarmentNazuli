<?php
/**
 * Student Quiz Dashboard / History
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/StudentMiddleware.php';
require_once APP_PATH . '/models/Quiz.php';
require_once APP_PATH . '/models/QuizResult.php';

StudentMiddleware::check();
$user = currentUser();

$moduleId = isset($_GET['module_id']) ? intval($_GET['module_id']) : null;

// Get available quizzes
$availableQuizzes = Quiz::getAvailableForStudent($user['id'], $moduleId);

// Get attempt counts and passed status for each quiz
$attemptCounts = [];
$passedQuizzes = [];
foreach ($availableQuizzes as $q) {
    $attemptCounts[$q['id']] = Quiz::getAttemptCount($q['id'], $user['id']);
    $passedQuizzes[$q['id']] = Quiz::hasPassed($q['id'], $user['id']);
}

// Get quiz history
$history = QuizResult::getHistoryByUser($user['id']);

$pageTitle = 'Kuis & Evaluasi';

ob_start();
?>

<div class="mb-4">
    <h2 style="margin-bottom: 8px;">🎮 Kuis Mini Game</h2>
    <p class="text-muted m-0">Jawab soal sambil bermain game seru! Kendalikan karakter dan pilih jawaban yang benar.</p>
</div>

<!-- Tabs -->
<div class="tabs mb-4">
    <button class="tab-btn active" onclick="switchTab('available')">Kuis Tersedia</button>
    <button class="tab-btn" onclick="switchTab('history')">Riwayat Nilai</button>
</div>

<!-- Available Quizzes Tab -->
<div id="tab-available" class="tab-content active">
    <?php if (empty($availableQuizzes)): ?>
        <div class="empty-state card">
            <i class='bx bx-task empty-icon'></i>
            <h3>Tidak Ada Kuis</h3>
            <p>Saat ini tidak ada kuis baru yang tersedia untuk dikerjakan.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-2">
            <?php foreach ($availableQuizzes as $q): ?>
                <div class="card" style="display: flex; flex-direction: column;">
                    <div class="card-body">
                        <div class="flex-between mb-2">
                            <?php if ($q['module_title']): ?>
                                <span class="badge badge-primary text-xs"><i class='bx bx-book-open'></i> <?= htmlspecialchars(truncate($q['module_title'], 30)) ?></span>
                            <?php else: ?>
                                <span class="badge badge-secondary text-xs">Evaluasi Umum</span>
                            <?php endif; ?>
                            
                            <?php if ($q['time_limit']): ?>
                                <span class="text-xs text-muted"><i class='bx bx-timer'></i> <?= $q['time_limit'] ?> Menit</span>
                            <?php endif; ?>
                        </div>
                        
                        <h3 style="font-size: 18px; margin-bottom: 8px;"><?= htmlspecialchars($q['title']) ?></h3>
                        <p class="text-muted text-sm mb-4" style="flex: 1;"><?= htmlspecialchars(truncate($q['description'], 100)) ?></p>
                        
                        <?php
                        $currentAttempts = $attemptCounts[$q['id']] ?? 0;
                        $maxAttempts = $q['max_attempts'] ?? 3;
                        $remainingAttempts = ($maxAttempts > 0 ? $maxAttempts - $currentAttempts : -1);
                        $hasPassed = $passedQuizzes[$q['id']] ?? false;
                        $canAttempt = !$hasPassed && ($maxAttempts <= 0 || $currentAttempts < $maxAttempts);
                        ?>
                        
                        <div style="border-top: 1px solid var(--border-light); padding-top: 16px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                <div>
                                    <div class="text-xs text-muted">Jumlah Soal</div>
                                    <div class="font-medium"><?= $q['question_count'] ?> Soal</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-muted">Percobaan</div>
                                    <div class="font-medium"><?= $currentAttempts ?>/<?= $maxAttempts > 0 ? $maxAttempts : '∞' ?></div>
                                </div>
                            </div>
                            <?php if ($hasPassed): ?>
                                <div class="text-xs text-success mb-2 font-bold"><i class='bx bx-check-circle'></i> Anda telah lulus kuis ini</div>
                            <?php endif; ?>
                            <?php if ($canAttempt): ?>
                                <a href="<?= APP_URL ?>/public/quiz/game.php?id=<?= $q['id'] ?>" class="btn btn-primary" style="width:100%; justify-content:center; background: linear-gradient(135deg,#6cf,#38bdf8); border:none; font-weight:800; font-size:15px;">
                                    🎮 Main Game!
                                </a>
                            <?php elseif ($hasPassed): ?>
                                <button class="btn btn-success" disabled style="width:100%; justify-content:center; opacity:0.7;">✅ Sudah Lulus</button>
                            <?php else: ?>
                                <button class="btn btn-secondary" disabled style="width:100%; justify-content:center; opacity:0.6;">Batas Percobaan Tercapai</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- History Tab -->
<div id="tab-history" class="tab-content" style="display: none;">
    <div class="card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Kuis</th>
                        <th>Tanggal Pengerjaan</th>
                        <th>Skor</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Anda belum pernah mengerjakan kuis.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td>
                                    <div class="font-medium" style="color: var(--text-primary);"><?= htmlspecialchars($h['quiz_title']) ?></div>
                                    <?php if ($h['module_title']): ?>
                                        <div class="text-xs text-muted"><?= htmlspecialchars(truncate($h['module_title'], 30)) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d M Y, H:i', strtotime($h['completed_at'])) ?></td>
                                <td>
                                    <div style="font-weight: 700; font-size: 16px; color: <?= $h['score'] >= 70 ? 'var(--success)' : 'var(--danger)' ?>;">
                                        <?= number_format($h['score'], 0) ?>
                                    </div>
                                    <div class="text-xs text-muted"><?= $h['correct_answers'] ?>/<?= $h['total_questions'] ?> Benar</div>
                                </td>
                                <td>
                                    <?php if ($h['score'] >= 70): ?>
                                        <span class="badge badge-success">Lulus</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Gagal</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= APP_URL ?>/public/quiz/result.php?id=<?= $h['id'] ?>" class="btn btn-sm btn-outline">Lihat Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function switchTab(tabName) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(content => content.style.display = 'none');
    
    event.currentTarget.classList.add('active');
    document.getElementById('tab-' + tabName).style.display = 'block';
}
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
