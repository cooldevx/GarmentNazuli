<?php
/**
 * Student Taking Quiz
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/StudentMiddleware.php';
require_once APP_PATH . '/models/Quiz.php';
require_once APP_PATH . '/models/Question.php';
require_once APP_PATH . '/controllers/QuizController.php';

StudentMiddleware::check();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$quiz = Quiz::find($id);

if (!$quiz || !$quiz['is_published']) {
    setFlash('danger', 'Kuis tidak ditemukan atau belum tersedia.');
    redirect('/public/quiz/history.php');
}

// Check max attempts
$user = currentUser();
$attemptCount = Quiz::getAttemptCount($id, $user['id']);
$maxAttempts = $quiz['max_attempts'] ?? 3;

// Check if already passed
if (Quiz::hasPassed($id, $user['id'])) {
    setFlash('success', 'Selamat! Anda telah lulus kuis ini dan tidak perlu mengerjakannya lagi.');
    redirect('/public/quiz/history.php');
}

if ($maxAttempts > 0 && $attemptCount >= $maxAttempts) {
    setFlash('danger', "Anda telah mencapai batas maksimal percobaan kuis ini ($maxAttempts kali).");
    redirect('/public/quiz/history.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    QuizController::submit($id);
}

$questions = Question::byQuiz($id);
if (empty($questions)) {
    setFlash('warning', 'Kuis ini belum memiliki soal.');
    redirect('/public/quiz/history.php');
}

$pageTitle = 'Mengerjakan Kuis: ' . htmlspecialchars($quiz['title']);

// Remove sidebar and navbar for focus mode
$hideSidebar = true;
$extraCss = "
<style>
    .quiz-container { max-width: 800px; margin: 0 auto; padding-top: 40px; padding-bottom: 80px; }
    .question-card { background: var(--bg-card); border-radius: var(--radius-lg); padding: 30px; box-shadow: var(--shadow-md); margin-bottom: 30px; display: none; }
    .question-card.active { display: block; animation: fadeIn 0.3s; }
    .q-text { font-size: 18px; line-height: 1.6; margin-bottom: 24px; font-weight: 500; }
    
    .option-label {
        display: flex; padding: 16px 20px; border: 2px solid var(--border-light); border-radius: var(--radius-md);
        margin-bottom: 12px; cursor: pointer; transition: all 0.2s; align-items: center; gap: 16px; font-size: 16px;
    }
    .option-label:hover { background: var(--bg-hover); border-color: var(--primary-300); }
    .option-input { display: none; }
    .option-input:checked + .option-label { border-color: var(--primary-500); background: var(--primary-50); }
    .option-input:checked + .option-label .opt-letter { background: var(--primary-500); color: white; border-color: var(--primary-500); }
    
    html[data-theme='dark'] .option-input:checked + .option-label { background: rgba(124, 58, 237, 0.1); }
    
    .opt-letter {
        width: 30px; height: 30px; border-radius: 50%; border: 1px solid var(--border-color); display: flex;
        align-items: center; justify-content: center; font-weight: 600; font-size: 14px; transition: all 0.2s;
    }
    
    .quiz-header {
        position: sticky; top: 0; background: var(--bg-card); padding: 16px 24px; z-index: 100;
        box-shadow: 0 4px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center;
        border-bottom: 1px solid var(--border-light);
    }
    
    .timer {
        font-size: 20px; font-weight: 700; font-family: monospace; color: var(--danger);
        display: flex; align-items: center; gap: 8px; background: rgba(239, 68, 68, 0.1);
        padding: 8px 16px; border-radius: var(--radius-full);
    }
    
    .q-nav { display: flex; justify-content: space-between; margin-top: 30px; }
    .q-dots { display: flex; gap: 8px; justify-content: center; margin-top: 20px; flex-wrap: wrap; }
    .q-dot {
        width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--border-light);
        display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 14px; font-weight: 600;
        background: var(--bg-card); transition: all 0.2s;
    }
    .q-dot.active { border-color: var(--primary-500); color: var(--primary-600); }
    .q-dot.answered { background: var(--primary-500); color: white; border-color: var(--primary-500); }
    
    /* Layout override to hide sidebar */
    .sidebar { display: none !important; }
    .main-content { margin-left: 0 !important; }
    .navbar { display: none !important; }
    .content-wrapper { margin-top: 0 !important; padding: 0 !important; }
    footer { display: none !important; }
</style>
";

ob_start();
?>

<div class="quiz-header">
    <div>
        <h2 style="margin: 0; font-size: 18px;"><?= htmlspecialchars($quiz['title']) ?></h2>
        <div class="text-xs text-muted">Soal <span id="current-q-num">1</span> dari <?= count($questions) ?></div>
    </div>
    
    <?php if ($quiz['time_limit']): ?>
        <div class="timer" id="timer">
            <i class='bx bx-timer'></i> <span id="time-display"><?= sprintf('%02d:00', $quiz['time_limit']) ?></span>
        </div>
    <?php else: ?>
        <div class="text-sm text-muted"><i class='bx bx-infinite'></i> Tanpa batas waktu</div>
    <?php endif; ?>
</div>

<div class="quiz-container">
    <form action="" method="POST" id="quiz-form">
        <?= csrfField() ?>
        
        <?php foreach ($questions as $index => $q): ?>
            <div class="question-card <?= $index === 0 ? 'active' : '' ?>" id="q-card-<?= $index ?>">
                <div class="q-text"><?= htmlspecialchars($q['question_text']) ?></div>
                
                <div class="options">
                    <?php 
                    $options = [
                        'A' => $q['option_a'],
                        'B' => $q['option_b'],
                        'C' => $q['option_c'],
                        'D' => $q['option_d']
                    ];
                    foreach ($options as $letter => $text): 
                    ?>
                        <input type="radio" name="answers[<?= $q['id'] ?>]" id="opt_<?= $q['id'] ?>_<?= $letter ?>" value="<?= $letter ?>" class="option-input" onchange="markAnswered(<?= $index ?>)">
                        <label for="opt_<?= $q['id'] ?>_<?= $letter ?>" class="option-label">
                            <span class="opt-letter"><?= $letter ?></span>
                            <span class="opt-text"><?= htmlspecialchars($text) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                
                <div class="q-nav">
                    <button type="button" class="btn btn-outline" onclick="prevQuestion(<?= $index ?>)" <?= $index === 0 ? 'disabled style="opacity:0;"' : '' ?>>
                        <i class='bx bx-left-arrow-alt'></i> Sebelumnya
                    </button>
                    
                    <?php if ($index === count($questions) - 1): ?>
                        <button type="button" class="btn btn-success" onclick="submitQuiz()">
                            Selesai & Kumpulkan <i class='bx bx-check'></i>
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-primary" onclick="nextQuestion(<?= $index ?>)">
                            Selanjutnya <i class='bx bx-right-arrow-alt'></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </form>
    
    <div class="q-dots">
        <?php for ($i = 0; $i < count($questions); $i++): ?>
            <div class="q-dot <?= $i === 0 ? 'active' : '' ?>" id="q-dot-<?= $i ?>" onclick="jumpToQuestion(<?= $i ?>)"><?= $i + 1 ?></div>
        <?php endfor; ?>
    </div>
</div>

<script>
    const totalQuestions = <?= count($questions) ?>;
    let currentIdx = 0;
    
    function showQuestion(idx) {
        document.querySelectorAll('.question-card').forEach(c => c.classList.remove('active'));
        document.querySelectorAll('.q-dot').forEach(d => d.classList.remove('active'));
        
        document.getElementById('q-card-' + idx).classList.add('active');
        document.getElementById('q-dot-' + idx).classList.add('active');
        document.getElementById('current-q-num').innerText = idx + 1;
        currentIdx = idx;
        window.scrollTo(0, 0);
    }
    
    function nextQuestion(idx) {
        if (idx < totalQuestions - 1) showQuestion(idx + 1);
    }
    
    function prevQuestion(idx) {
        if (idx > 0) showQuestion(idx - 1);
    }
    
    function jumpToQuestion(idx) {
        showQuestion(idx);
    }
    
    function markAnswered(idx) {
        document.getElementById('q-dot-' + idx).classList.add('answered');
        
        // Auto next after slight delay (optional, UX enhancement)
        setTimeout(() => {
            if (idx < totalQuestions - 1) {
                nextQuestion(idx);
            }
        }, 300);
    }
    
    function submitQuiz() {
        // Check if all answered
        const answeredCount = document.querySelectorAll('.q-dot.answered').length;
        if (answeredCount < totalQuestions) {
            if (!confirm(`Anda baru menjawab ${answeredCount} dari ${totalQuestions} soal. Yakin ingin mengumpulkan sekarang?`)) {
                return;
            }
        } else {
            if (!confirm('Anda yakin ingin mengumpulkan jawaban?')) {
                return;
            }
        }
        document.getElementById('quiz-form').submit();
    }
    
    <?php if ($quiz['time_limit']): ?>
    // Timer Logic
    let timeLeft = <?= $quiz['time_limit'] * 60 ?>; // in seconds
    const timeDisplay = document.getElementById('time-display');
    const timerEl = document.getElementById('timer');
    
    const countdown = setInterval(() => {
        timeLeft--;
        
        let minutes = Math.floor(timeLeft / 60);
        let seconds = timeLeft % 60;
        
        timeDisplay.innerText = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        
        if (timeLeft <= 60) {
            timerEl.style.animation = 'pulse 1s infinite alternate';
        }
        
        if (timeLeft <= 0) {
            clearInterval(countdown);
            alert('Waktu habis! Jawaban Anda akan dikumpulkan otomatis.');
            document.getElementById('quiz-form').submit();
        }
    }, 1000);
    
    // Prevent accidental reload
    window.addEventListener('beforeunload', function (e) {
        e.preventDefault();
        e.returnValue = '';
    });
    // Remove beforeunload listener on form submit
    document.getElementById('quiz-form').addEventListener('submit', function() {
        window.removeEventListener('beforeunload', function (e) { e.preventDefault(); e.returnValue = ''; });
    });
    <?php endif; ?>
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
