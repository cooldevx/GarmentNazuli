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
    
    /* Drag and Drop Styles */
    .dd-container {
        display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin: 24px 0;
    }
    .dd-images, .dd-answers {
        background: var(--bg-secondary); border: 2px dashed var(--border-light); border-radius: var(--radius-md);
        padding: 16px; min-height: 200px; display: flex; flex-wrap: wrap; gap: 12px; align-content: flex-start;
    }
    .dd-item {
        background: var(--bg-card); border: 2px solid var(--border-light); border-radius: var(--radius-md); padding: 12px;
        cursor: grab; display: flex; align-items: center; gap: 8px; user-select: none;
    }
    .dd-item:active { cursor: grabbing; }
    .dd-item.dragging { opacity: 0.5; transform: scale(1.05); }
    .dd-item img { max-width: 80px; max-height: 80px; border-radius: 4px; }
    .dd-item .label { font-weight: 600; }
    .dd-dropzone {
        min-height: 60px; border: 2px dashed var(--primary-300); border-radius: var(--radius-md);
        padding: 8px; display: flex; align-items: center; gap: 8px; margin-bottom: 8px; transition: all 0.2s;
    }
    .dd-dropzone.highlight { border-color: var(--primary-500); background: rgba(124, 58, 237, 0.05); }
    .dd-dropzone .placeholder { color: var(--text-muted); font-size: 14px; }
    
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
        
        <?php foreach ($questions as $index => $q): 
            $questionType = $q['question_type'] ?? 'multiple_choice';
            $questionData = json_decode($q['question_data'] ?? '', true);
        ?>
            <div class="question-card <?= $index === 0 ? 'active' : '' ?>" id="q-card-<?= $index ?>" data-question-id="<?= $q['id'] ?>" data-question-type="<?= $questionType ?>">
                <div class="q-text"><?= htmlspecialchars($q['question_text']) ?></div>
                <?php if (!empty($q['question_image'])): ?>
                    <div style="margin-bottom: 24px;">
                        <img src="<?= htmlspecialchars($q['question_image']) ?>" alt="Gambar Pertanyaan" style="max-width: 100%; border-radius: var(--radius-md);">
                    </div>
                <?php endif; ?>
                
                <?php if ($questionType === 'drag_and_drop'): ?>
                    <div class="dd-container" id="dd-<?= $index ?>">
                        <div>
                            <label class="form-label" style="display:block; margin-bottom:8px;">Gambar (Seret ke kolom pasangan)</label>
                            <div class="dd-images" id="dd-images-<?= $index ?>">
                                <?php 
                                // Create list of images with original index
                                $imageItems = [];
                                if (is_array($questionData)) {
                                    foreach ($questionData as $pairIdx => $pair) {
                                        if (!empty($pair['image'])) {
                                            $imageItems[] = ['pairIdx' => $pairIdx, 'image' => $pair['image']];
                                        }
                                    }
                                }
                                // Shuffle images
                                shuffle($imageItems);
                                foreach ($imageItems as $item): 
                                ?>
                                    <div class="dd-item" draggable="true" data-pair-idx="<?= $item['pairIdx'] ?>" data-type="image">
                                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="Gambar" style="max-width:100%;">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div>
                            <label class="form-label" style="display:block; margin-bottom:8px;">Jawaban (Seret ke kolom pasangan)</label>
                            <div class="dd-answers" id="dd-answers-<?= $index ?>">
                                <?php 
                                $answerItems = [];
                                if (is_array($questionData)) {
                                    foreach ($questionData as $pairIdx => $pair) {
                                        if (!empty($pair['answer'])) {
                                            $answerItems[] = ['pairIdx' => $pairIdx, 'answer' => $pair['answer']];
                                        }
                                    }
                                }
                                shuffle($answerItems);
                                foreach ($answerItems as $item): 
                                ?>
                                    <div class="dd-item" draggable="true" data-pair-idx="<?= $item['pairIdx'] ?>" data-type="answer">
                                        <span class="label"><?= htmlspecialchars($item['answer']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <!-- Drop zones for pairs -->
                    <div style="margin-top:16px;">
                        <label class="form-label">Pasangkan Gambar dan Jawaban</label>
                        <div id="dd-dropzones-<?= $index ?>" class="dd-pair-zones">
                            <?php if (is_array($questionData)): ?>
                                <?php foreach ($questionData as $pairIdx => $pair): ?>
                                    <div class="dd-pair-zone" id="dd-pair-zone-<?= $index ?>-<?= $pairIdx ?>" style="display:flex; gap:12px; margin-bottom:12px; border:2px dashed #e0e0e0; padding:12px; border-radius:8px;">
                                        <div class="dd-dropzone" id="dd-dropzone-image-<?= $index ?>-<?= $pairIdx ?>" data-dropzone="<?= $pairIdx ?>" data-type="image" style="flex:1; border:1px dashed #ccc; min-height:80px; display:flex; align-items:center; justify-content:center; border-radius:4px; background:#f9f9f9;">
                                            <span class="placeholder">Letakkan Gambar</span>
                                        </div>
                                        <span style="align-self:center; font-weight:bold;600;">↔️</span>
                                        <div class="dd-dropzone" id="dd-dropzone-answer-<?= $index ?>-<?= $pairIdx ?>" data-dropzone="<?= $pairIdx ?>" data-type="answer" style="flex:1; border:1px dashed #ccc; min-height:80px; display:flex; align-items:center; justify-content:center; border-radius:4px; background:#f9f9f9;">
                                            <span class="placeholder">Letakkan Jawaban</span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <input type="hidden" name="answers[<?= $q['id'] ?>]" id="dd-answer-<?= $q['id'] ?>" value="">
                <?php elseif ($questionType === 'dropdown'): ?>
                    <div class="form-group">
                        <label class="form-label">Pilih Jawaban</label>
                        <select name="answers[<?= $q['id'] ?>]" class="form-control" style="padding: 14px; font-size: 16px;" onchange="markAnswered(<?= $index ?>)" required>
                            <option value="">-- Pilih Jawaban --</option>
                            <?php
                            $ddOptions = ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']];
                            foreach ($ddOptions as $letter => $text):
                                if (empty($text)) continue;
                            ?>
                                <option value="<?= $letter ?>"><?= htmlspecialchars($text) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php elseif ($questionType === 'categorize'): ?>
                    <?php
                        $catData = is_array($questionData) ? $questionData : [];
                        $categories = $catData['categories'] ?? [];
                        $catItems = $catData['items'] ?? [];
                    ?>
                    <div class="flex-col gap-3">
                        <?php foreach ($catItems as $itemIdx => $item): ?>
                            <div style="display:flex; align-items:center; gap:16px; padding:14px 16px; border:1px solid var(--border-light); border-radius:var(--radius-md);">
                                <span style="flex:1; font-weight:500;"><?= htmlspecialchars($item['text'] ?? '') ?></span>
                                <select name="answers[<?= $q['id'] ?>][<?= $itemIdx ?>]" class="form-control" style="max-width:240px; margin:0;" onchange="markAnswered(<?= $index ?>)" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach ($categories as $catIdx => $catName): ?>
                                        <option value="<?= $catIdx ?>"><?= htmlspecialchars($catName) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($questionType === 'match'): ?>
                    <?php
                        $matchData = is_array($questionData) ? $questionData : [];
                        $matchLeft = $matchData['left'] ?? [];
                        $matchRight = $matchData['right'] ?? [];
                        $rightShuffled = [];
                        foreach ($matchRight as $i => $val) {
                            $rightShuffled[] = ['idx' => $i, 'text' => $val];
                        }
                        shuffle($rightShuffled);
                    ?>
                    <div class="flex-col gap-3">
                        <?php foreach ($matchLeft as $leftIdx => $leftVal): ?>
                            <div style="display:flex; align-items:center; gap:16px; padding:14px 16px; border:1px solid var(--border-light); border-radius:var(--radius-md);">
                                <span style="flex:1; font-weight:500;"><?= htmlspecialchars($leftVal) ?></span>
                                <select name="answers[<?= $q['id'] ?>][<?= $leftIdx ?>]" class="form-control" style="max-width:240px; margin:0;" onchange="markAnswered(<?= $index ?>)" required>
                                    <option value="">-- Pilih Pasangan --</option>
                                    <?php foreach ($rightShuffled as $r): ?>
                                        <option value="<?= $r['idx'] ?>"><?= htmlspecialchars($r['text']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="options">
                        <?php 
                        if ($questionType === 'true_false') {
                            $options = [
                                'A' => ['text' => 'Benar', 'image' => null],
                                'B' => ['text' => 'Salah', 'image' => null]
                            ];
                        } else {
                            $options = [
                                'A' => ['text' => $q['option_a'], 'image' => $q['option_a_image'] ?? null],
                                'B' => ['text' => $q['option_b'], 'image' => $q['option_b_image'] ?? null],
                                'C' => ['text' => $q['option_c'], 'image' => $q['option_c_image'] ?? null],
                                'D' => ['text' => $q['option_d'], 'image' => $q['option_d_image'] ?? null]
                            ];
                        }
                        foreach ($options as $letter => $opt): 
                            if (empty($opt['text']) && empty($opt['image'])) continue;
                        ?>
                            <?php if ($questionType === 'multi_select'): ?>
                                <input type="checkbox" name="answers[<?= $q['id'] ?>][]" id="opt_<?= $q['id'] ?>_<?= $letter ?>" value="<?= $letter ?>" class="option-input" onchange="markAnswered(<?= $index ?>)">
                            <?php else: ?>
                                <input type="radio" name="answers[<?= $q['id'] ?>]" id="opt_<?= $q['id'] ?>_<?= $letter ?>" value="<?= $letter ?>" class="option-input" onchange="markAnswered(<?= $index ?>)">
                            <?php endif; ?>
                            <label for="opt_<?= $q['id'] ?>_<?= $letter ?>" class="option-label">
                                <span class="opt-letter"><?= $letter ?></span>
                                <?php if (!empty($opt['image'])): ?>
                                    <img src="<?= htmlspecialchars($opt['image']) ?>" alt="Gambar Pilihan" style="max-width: 100px; max-height: 100px; border-radius: var(--radius-sm);">
                                <?php endif; ?>
                                <?php if (!empty($opt['text'])): ?>
                                    <span class="opt-text"><?= htmlspecialchars($opt['text']) ?></span>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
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
    let draggedItem = null;
    
    // Drag and Drop Logic
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize drag and drop for all question cards
        document.querySelectorAll('.question-card').forEach(card => {
            const qType = card.getAttribute('data-question-type');
            if (qType === 'drag_and_drop') {
                initDragAndDrop(card);
            }
        });
    });

    function initDragAndDrop(card) {
        const qIndex = Array.from(document.querySelectorAll('.question-card')).indexOf(card);
        const ddItems = card.querySelectorAll('.dd-item');
        const dropzones = card.querySelectorAll('.dd-dropzone');
        
        ddItems.forEach(item => {
            item.addEventListener('dragstart', handleDragStart);
            item.addEventListener('dragend', handleDragEnd);
        });
        
        dropzones.forEach(zone => {
            zone.addEventListener('dragover', handleDragOver);
            zone.addEventListener('dragenter', handleDragEnter);
            zone.addEventListener('dragleave', handleDragLeave);
            zone.addEventListener('drop', handleDrop);
        });
    }
    
    function handleDragStart(e) {
        draggedItem = this;
        this.classList.add('dragging');
        e.dataTransfer.setData('text/plain', this.getAttribute('data-pair-idx'));
        e.dataTransfer.setData('type', this.getAttribute('data-type'));
    }
    
    function handleDragEnd() {
        this.classList.remove('dragging');
    }
    
    function handleDragOver(e) {
        e.preventDefault();
    }
    
    function handleDragEnter(e) {
        e.preventDefault();
        this.classList.add('highlight');
    }
    
    function handleDragLeave() {
        this.classList.remove('highlight');
    }
    
    function handleDrop(e) {
        e.preventDefault();
        this.classList.remove('highlight');
        
        if (!draggedItem) return;
        
        // Check if this dropzone accepts this type of item
        const zoneType = this.getAttribute('data-type');
        const itemType = draggedItem.getAttribute('data-type');
        
        if (zoneType !== itemType) {
            return; // Don't allow dropping wrong type
        }
        
        // If dropzone already has an item, move it back to original container
        const existingItems = this.querySelectorAll('.dd-item');
        existingItems.forEach(item => {
            const containerId = item.getAttribute('data-type') === 'image' ? 
                'dd-images-' + currentIdx : 'dd-answers-' + currentIdx;
            document.getElementById(containerId).appendChild(item);
        });
        
        // Remove placeholder if present
        const placeholder = this.querySelector('.placeholder');
        if (placeholder) {
            placeholder.remove();
        }
        
        // Add dragged item to dropzone
        this.appendChild(draggedItem);
        
        // Update hidden input
        updateDdAnswer(currentIdx);
        markAnswered(currentIdx);
    }
    
    function updateDdAnswer(qIndex) {
        const card = document.getElementById('q-card-' + qIndex);
        const qId = card.getAttribute('data-question-id');
        const pairZones = card.querySelectorAll('.dd-pair-zone');
        
        const pairs = [];
        pairZones.forEach(pairZone => {
            const imageDropzone = pairZone.querySelector('[data-type="image"]');
            const answerDropzone = pairZone.querySelector('[data-type="answer"]');
            const imageItem = imageDropzone?.querySelector('.dd-item');
            const answerItem = answerDropzone?.querySelector('.dd-item');
            
            if (imageItem && answerItem) {
                pairs.push({
                    'image-idx': imageItem.getAttribute('data-pair-idx'),
                    'answer-idx': answerItem.getAttribute('data-pair-idx')
                });
            }
        });
        
        document.getElementById('dd-answer-' + qId).value = JSON.stringify(pairs);
    }
    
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
