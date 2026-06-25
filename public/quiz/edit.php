<?php
/**
 * Edit Quiz Form
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/TeacherMiddleware.php';
require_once APP_PATH . '/models/Quiz.php';
require_once APP_PATH . '/models/Question.php';
require_once APP_PATH . '/models/Module.php';
require_once APP_PATH . '/controllers/QuizController.php';

TeacherMiddleware::check();
$user = currentUser();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$quiz = Quiz::find($id);

if (!$quiz || ($user['role'] !== 'admin' && $quiz['teacher_id'] != $user['id'])) {
    setFlash('danger', 'Kuis tidak ditemukan atau Anda tidak memiliki izin.');
    redirect('/public/quiz/manage.php');
}

$questions = Question::byQuiz($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    QuizController::update($id);
}

// Get modules for dropdown
if ($user['role'] === 'admin') {
    $modules = Module::all(false);
} else {
    $modules = Module::byTeacher($user['id']);
}

$pageTitle = 'Edit Kuis';

$extraCss = "
<style>
    .question-card {
        border: 1px solid var(--border-light);
        border-radius: var(--radius-md);
        padding: 20px;
        margin-bottom: 24px;
        background: var(--bg-card);
        position: relative;
    }
    .question-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--border-light);
    }
    .remove-question {
        color: var(--danger);
        cursor: pointer;
        background: none;
        border: none;
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 13px;
    }
    .remove-question:hover { text-decoration: underline; }
    .option-row {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
    }
    .option-label {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-secondary);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-md);
        font-weight: 600;
        flex-shrink: 0;
    }
</style>
";

ob_start();
?>

<div class="mb-4">
    <a href="<?= APP_URL ?>/public/quiz/manage.php" class="text-muted" style="display: inline-flex; align-items: center; gap: 4px; margin-bottom: 16px;">
        <i class='bx bx-arrow-back'></i> Kembali ke Pengelolaan Kuis
    </a>
    <h2>Edit Kuis</h2>
</div>

<form action="" method="POST" id="quiz-form">
    <?= csrfField() ?>
    
    <div class="grid" style="grid-template-columns: 1fr 300px; gap: 24px;">
        <!-- Left: Questions -->
        <div>
            <div id="questions-container">
                <?php if (empty($questions)): ?>
                    <!-- Question 1 Template -->
                    <div class="question-card" data-index="0">
                        <div class="question-header">
                            <h4 style="margin: 0;">Soal <span class="q-number">1</span></h4>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Pertanyaan <span class="text-danger">*</span></label>
                            <textarea name="questions[0][question_text]" class="form-control" rows="3" required></textarea>
                        </div>
                        
                        <div class="form-group mb-4">
                            <label class="form-label">Pilihan Jawaban <span class="text-danger">*</span></label>
                            
                            <div class="option-row">
                                <div class="option-label">A</div>
                                <input type="text" name="questions[0][option_a]" class="form-control" style="margin: 0;" required>
                                <input type="radio" name="questions[0][correct_answer]" value="A" required title="Tandai sebagai jawaban benar">
                            </div>
                            
                            <div class="option-row">
                                <div class="option-label">B</div>
                                <input type="text" name="questions[0][option_b]" class="form-control" style="margin: 0;" required>
                                <input type="radio" name="questions[0][correct_answer]" value="B" required title="Tandai sebagai jawaban benar">
                            </div>
                            
                            <div class="option-row">
                                <div class="option-label">C</div>
                                <input type="text" name="questions[0][option_c]" class="form-control" style="margin: 0;" required>
                                <input type="radio" name="questions[0][correct_answer]" value="C" required title="Tandai sebagai jawaban benar">
                            </div>
                            
                            <div class="option-row">
                                <div class="option-label">D</div>
                                <input type="text" name="questions[0][option_d]" class="form-control" style="margin: 0;" required>
                                <input type="radio" name="questions[0][correct_answer]" value="D" required title="Tandai sebagai jawaban benar">
                            </div>
                            <div class="form-text mt-2 text-warning"><i class='bx bx-info-circle'></i> Pilih radio button di sebelah kanan untuk menandai jawaban yang benar.</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Penjelasan Jawaban (Opsional)</label>
                            <textarea name="questions[0][explanation]" class="form-control" rows="2" placeholder="Muncul setelah siswa selesai mengerjakan kuis"></textarea>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($questions as $idx => $q): ?>
                        <div class="question-card" data-index="<?= $idx ?>">
                            <div class="question-header">
                                <h4 style="margin: 0;">Soal <span class="q-number"><?= $idx + 1 ?></span></h4>
                                <?php if ($idx > 0): ?>
                                    <button type="button" class="remove-question"><i class='bx bx-trash'></i> Hapus Soal</button>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Pertanyaan <span class="text-danger">*</span></label>
                                <textarea name="questions[<?= $idx ?>][question_text]" class="form-control" rows="3" required><?= htmlspecialchars($q['question_text']) ?></textarea>
                            </div>
                            
                            <div class="form-group mb-4">
                                <label class="form-label">Pilihan Jawaban <span class="text-danger">*</span></label>
                                
                                <?php foreach (['A', 'B', 'C', 'D'] as $opt): ?>
                                <div class="option-row">
                                    <div class="option-label"><?= $opt ?></div>
                                    <input type="text" name="questions[<?= $idx ?>][option_<?= strtolower($opt) ?>]" class="form-control" style="margin: 0;" required value="<?= htmlspecialchars($q['option_' . strtolower($opt)]) ?>">
                                    <input type="radio" name="questions[<?= $idx ?>][correct_answer]" value="<?= $opt ?>" required <?= $q['correct_answer'] == $opt ? 'checked' : '' ?> title="Tandai sebagai jawaban benar">
                                </div>
                                <?php endforeach; ?>
                                <div class="form-text mt-2 text-warning"><i class='bx bx-info-circle'></i> Pilih radio button di sebelah kanan untuk menandai jawaban yang benar.</div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Penjelasan Jawaban (Opsional)</label>
                                <textarea name="questions[<?= $idx ?>][explanation]" class="form-control" rows="2" placeholder="Muncul setelah siswa selesai mengerjakan kuis"><?= htmlspecialchars($q['explanation'] ?? '') ?></textarea>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <button type="button" id="add-question-btn" class="btn btn-outline btn-block mb-4" style="border-style: dashed;">
                <i class='bx bx-plus'></i> Tambah Soal
            </button>
        </div>
        
        <!-- Right: Quiz Settings -->
        <div class="flex-col gap-4">
            <div class="card" style="position: sticky; top: 100px;">
                <div class="card-header">
                    <h3>Pengaturan Kuis</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="title" class="form-label">Judul Kuis <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" required placeholder="Contoh: Kuis Dasar Menjahit" value="<?= htmlspecialchars($quiz['title']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="module_id" class="form-label">Terkait Modul</label>
                        <select id="module_id" name="module_id" class="form-control">
                            <option value="">- Evaluasi Umum -</option>
                            <?php foreach ($modules as $m): ?>
                                <option value="<?= $m['id'] ?>" <?= $quiz['module_id'] == $m['id'] ? 'selected' : '' ?>><?= htmlspecialchars(truncate($m['title'], 40)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="time_limit" class="form-label">Batas Waktu (Menit)</label>
                        <input type="number" id="time_limit" name="time_limit" class="form-control" min="1" placeholder="Kosongkan jika tanpa batas waktu" value="<?= $quiz['time_limit'] ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="max_attempts" class="form-label">Batas Maksimal Percobaan</label>
                        <input type="number" id="max_attempts" name="max_attempts" class="form-control" min="1" placeholder="Kosongkan untuk tanpa batas" value="<?= $quiz['max_attempts'] ?? 3 ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="description" class="form-label">Deskripsi / Petunjuk</label>
                        <textarea id="description" name="description" class="form-control" rows="3"><?= htmlspecialchars($quiz['description'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-group form-check" style="margin-top: 24px;">
                        <input type="checkbox" id="is_published" name="is_published" value="1" <?= $quiz['is_published'] ? 'checked' : '' ?>>
                        <label for="is_published" style="font-weight: 500;">Rilis Kuis</label>
                    </div>
                    
                    <hr class="my-4" style="border-color: var(--border-light);">
                    
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class='bx bx-save'></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('questions-container');
    const addBtn = document.getElementById('add-question-btn');
    let questionIndex = <?= empty($questions) ? 1 : count($questions) ?>;
    
    addBtn.addEventListener('click', function() {
        const html = `
        <div class="question-card" data-index="${questionIndex}">
            <div class="question-header">
                <h4 style="margin: 0;">Soal <span class="q-number">${questionIndex + 1}</span></h4>
                <button type="button" class="remove-question"><i class='bx bx-trash'></i> Hapus Soal</button>
            </div>
            
            <div class="form-group">
                <label class="form-label">Pertanyaan <span class="text-danger">*</span></label>
                <textarea name="questions[${questionIndex}][question_text]" class="form-control" rows="3" required></textarea>
            </div>
            
            <div class="form-group mb-4">
                <label class="form-label">Pilihan Jawaban <span class="text-danger">*</span></label>
                
                <div class="option-row">
                    <div class="option-label">A</div>
                    <input type="text" name="questions[${questionIndex}][option_a]" class="form-control" style="margin: 0;" required>
                    <input type="radio" name="questions[${questionIndex}][correct_answer]" value="A" required>
                </div>
                
                <div class="option-row">
                    <div class="option-label">B</div>
                    <input type="text" name="questions[${questionIndex}][option_b]" class="form-control" style="margin: 0;" required>
                    <input type="radio" name="questions[${questionIndex}][correct_answer]" value="B" required>
                </div>
                
                <div class="option-row">
                    <div class="option-label">C</div>
                    <input type="text" name="questions[${questionIndex}][option_c]" class="form-control" style="margin: 0;" required>
                    <input type="radio" name="questions[${questionIndex}][correct_answer]" value="C" required>
                </div>
                
                <div class="option-row">
                    <div class="option-label">D</div>
                    <input type="text" name="questions[${questionIndex}][option_d]" class="form-control" style="margin: 0;" required>
                    <input type="radio" name="questions[${questionIndex}][correct_answer]" value="D" required>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Penjelasan Jawaban (Opsional)</label>
                <textarea name="questions[${questionIndex}][explanation]" class="form-control" rows="2"></textarea>
            </div>
        </div>
        `;
        
        container.insertAdjacentHTML('beforeend', html);
        questionIndex++;
        updateQuestionNumbers();
    });
    
    container.addEventListener('click', function(e) {
        if (e.target.closest('.remove-question')) {
            const card = e.target.closest('.question-card');
            card.remove();
            updateQuestionNumbers();
        }
    });
    
    function updateQuestionNumbers() {
        const cards = container.querySelectorAll('.question-card');
        cards.forEach((card, i) => {
            card.querySelector('.q-number').innerText = i + 1;
        });
    }
});
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>