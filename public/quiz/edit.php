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

if (!$quiz || ($quiz['teacher_id'] != $user['id'])) {
    setFlash('danger', 'Kuis tidak ditemukan atau Anda tidak memiliki izin.');
    redirect('/public/quiz/manage.php');
}

$questions = Question::byQuiz($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    QuizController::update($id);
}

// Get modules for dropdown
$modules = Module::byTeacher($user['id']);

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
    .dd-item {
        padding: 10px;
        border: 1px solid var(--border-light);
        border-radius: var(--radius-sm);
        margin-bottom: 8px;
        background: var(--bg-secondary);
        display: flex;
        gap: 10px;
        align-items: center;
    }
    .dd-item img {
        max-width: 100px;
        max-height: 100px;
        border-radius: 4px;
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

<form action="" method="POST" id="quiz-form" enctype="multipart/form-data">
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
                        
                        <div class="grid" style="grid-template-columns: 1fr 100px; gap: 16px;">
                            <div class="form-group">
                                <label class="form-label">Tipe Soal</label>
                                <select name="questions[0][question_type]" class="form-control question-type-select" data-question-index="0" onchange="toggleQuestionFields(0)">
                                    <option value="multiple_choice">🎮 Pilihan Ganda (Satu Jawaban)</option>
                                    <option value="true_false">🎮 Benar / Salah</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Bobot (Poin)</label>
                                <input type="number" name="questions[0][points]" class="form-control" value="10" min="1" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Pertanyaan <span class="text-danger">*</span></label>
                            <textarea name="questions[0][question_text]" class="form-control" rows="3" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Gambar Pertanyaan (Opsional)</label>
                            <input type="file" name="questions[0][question_image]" class="form-control" accept="image/*">
                        </div>
                        
                        <!-- Multiple Choice / Multi Select -->
                        <div class="form-group mb-4 options-container" id="options-container-0">
                            <label class="form-label">Pilihan Jawaban <span class="text-danger">*</span></label>
                            
                            <div class="option-row" style="flex-wrap: wrap;">
                                <div class="option-label">A</div>
                                <input type="text" name="questions[0][option_a]" class="form-control" style="margin: 0; flex: 1;">
                                <input type="file" name="questions[0][option_a_image]" class="form-control" accept="image/*" style="max-width: 200px;">
                                <input type="radio" name="questions[0][correct_answer]" value="A" class="correct-radio" title="Tandai sebagai jawaban benar">
                                <input type="checkbox" name="questions[0][correct_answer][]" value="A" class="correct-checkbox" style="display:none;" title="Tandai sebagai jawaban benar">
                            </div>
                            
                            <div class="option-row" style="flex-wrap: wrap;">
                                <div class="option-label">B</div>
                                <input type="text" name="questions[0][option_b]" class="form-control" style="margin: 0; flex: 1;">
                                <input type="file" name="questions[0][option_b_image]" class="form-control" accept="image/*" style="max-width: 200px;">
                                <input type="radio" name="questions[0][correct_answer]" value="B" class="correct-radio" title="Tandai sebagai jawaban benar">
                                <input type="checkbox" name="questions[0][correct_answer][]" value="B" class="correct-checkbox" style="display:none;" title="Tandai sebagai jawaban benar">
                            </div>
                            
                            <div class="option-row" style="flex-wrap: wrap;">
                                <div class="option-label">C</div>
                                <input type="text" name="questions[0][option_c]" class="form-control" style="margin: 0; flex: 1;">
                                <input type="file" name="questions[0][option_c_image]" class="form-control" accept="image/*" style="max-width: 200px;">
                                <input type="radio" name="questions[0][correct_answer]" value="C" class="correct-radio" title="Tandai sebagai jawaban benar">
                                <input type="checkbox" name="questions[0][correct_answer][]" value="C" class="correct-checkbox" style="display:none;" title="Tandai sebagai jawaban benar">
                            </div>
                            
                            <div class="option-row" style="flex-wrap: wrap;">
                                <div class="option-label">D</div>
                                <input type="text" name="questions[0][option_d]" class="form-control" style="margin: 0; flex: 1;">
                                <input type="file" name="questions[0][option_d_image]" class="form-control" accept="image/*" style="max-width: 200px;">
                                <input type="radio" name="questions[0][correct_answer]" value="D" class="correct-radio" title="Tandai sebagai jawaban benar">
                                <input type="checkbox" name="questions[0][correct_answer][]" value="D" class="correct-checkbox" style="display:none;" title="Tandai sebagai jawaban benar">
                            </div>
                            
                            <div class="form-group form-check partial-score-container" id="partial-score-0" style="display:none; margin-top: 12px;">
                                <input type="checkbox" id="allow_partial_0" name="questions[0][allow_partial_score]" value="1">
                                <label for="allow_partial_0" style="font-weight: 500;">Izinkan skor parsial (untuk jawaban yang sebagian benar)</label>
                            </div>
                        </div>
                        
                        <!-- True/False -->
                        <div class="form-group mb-4 truefalse-container" id="truefalse-container-0" style="display:none;">
                            <label class="form-label">Jawaban Benar <span class="text-danger">*</span></label>
                            <div class="grid grid-2">
                                <div class="option-row">
                                    <div class="option-label">T</div>
                                    <span style="padding: 8px 12px; background: var(--bg-secondary); border-radius: var(--radius-sm);">Benar</span>
                                    <input type="radio" name="questions[0][correct_answer]" value="A" class="correct-radio" title="Tandai sebagai jawaban benar">
                                </div>
                                <div class="option-row">
                                    <div class="option-label">F</div>
                                    <span style="padding: 8px 12px; background: var(--bg-secondary); border-radius: var(--radius-sm);">Salah</span>
                                    <input type="radio" name="questions[0][correct_answer]" value="B" class="correct-radio" title="Tandai sebagai jawaban benar">
                                </div>
                            </div>
                            <input type="hidden" name="questions[0][option_a]" value="Benar">
                            <input type="hidden" name="questions[0][option_b]" value="Salah">
                            <input type="hidden" name="questions[0][option_c]" value="">
                            <input type="hidden" name="questions[0][option_d]" value="">
                        </div>

                        <!-- Drag and Drop -->
                        <div class="form-group mb-4 drag-drop-container" id="drag-drop-container-0" style="display:none;">
                            <label class="form-label">Pasangan Gambar & Jawaban</label>
                            <div id="dd-pairs-0" class="dd-pairs">
                                <div class="dd-item" data-pair-index="0">
                                    <div style="flex:1;">
                                        <label class="form-label">Gambar 1</label>
                                        <input type="file" name="questions[0][dd_images][]" class="form-control" accept="image/*">
                                    </div>
                                    <div style="flex:1;">
                                        <label class="form-label">Jawaban 1</label>
                                        <input type="text" name="questions[0][dd_answers][]" class="form-control">
                                    </div>
                                    <button type="button" onclick="removeDdPair(0, 0)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                                </div>
                                <div class="dd-item" data-pair-index="1">
                                    <div style="flex:1;">
                                        <label class="form-label">Gambar 2</label>
                                        <input type="file" name="questions[0][dd_images][]" class="form-control" accept="image/*">
                                    </div>
                                    <div style="flex:1;">
                                        <label class="form-label">Jawaban 2</label>
                                        <input type="text" name="questions[0][dd_answers][]" class="form-control">
                                    </div>
                                    <button type="button" onclick="removeDdPair(0, 1)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                                </div>
                            </div>
                            <button type="button" onclick="addDdPair(0)" class="btn btn-outline mt-2"><i class="bx bx-plus"></i> Tambah Pasangan</button>
                            <input type="hidden" id="dd_pairs_0" name="questions[0][dd_pairs]" value="2">
                            <div class="form-text mt-2 text-info">
                                <i class="bx bx-info-circle"></i> Tambahkan pasangan gambar dan jawaban yang sesuai!
                            </div>
                        </div>

                        <!-- Categorize -->
                        <div class="form-group mb-4 categorize-container" id="categorize-container-0" style="display:none;">
                            <label class="form-label">Daftar Kategori (pisahkan dengan koma) <span class="text-danger">*</span></label>
                            <input type="text" name="questions[0][cat_categories]" class="form-control" placeholder="Contoh: Alat Jahit, Bahan Jahit" oninput="refreshCatSelects(0)">
                            <label class="form-label mt-3">Item & Kategori yang Sesuai</label>
                            <div id="cat-items-0" class="cat-items">
                                <div class="dd-item" data-item-index="0">
                                    <div style="flex:1;">
                                        <label class="form-label">Nama Item 1</label>
                                        <input type="text" name="questions[0][cat_items][]" class="form-control">
                                    </div>
                                    <div style="flex:1;">
                                        <label class="form-label">Kategori</label>
                                        <select name="questions[0][cat_item_category][]" class="form-control cat-select"></select>
                                    </div>
                                    <button type="button" onclick="removeCatItem(0, 0)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                                </div>
                                <div class="dd-item" data-item-index="1">
                                    <div style="flex:1;">
                                        <label class="form-label">Nama Item 2</label>
                                        <input type="text" name="questions[0][cat_items][]" class="form-control">
                                    </div>
                                    <div style="flex:1;">
                                        <label class="form-label">Kategori</label>
                                        <select name="questions[0][cat_item_category][]" class="form-control cat-select"></select>
                                    </div>
                                    <button type="button" onclick="removeCatItem(0, 1)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                                </div>
                            </div>
                            <button type="button" onclick="addCatItem(0)" class="btn btn-outline mt-2"><i class="bx bx-plus"></i> Tambah Item</button>
                            <input type="hidden" id="cat_items_0" name="questions[0][cat_item_count]" value="2">
                            <div class="form-text mt-2 text-info"><i class="bx bx-info-circle"></i> Isi kategori dulu, lalu pilih kategori untuk tiap item.</div>
                        </div>

                        <!-- Match -->
                        <div class="form-group mb-4 match-container" id="match-container-0" style="display:none;">
                            <label class="form-label">Pasangan Kolom Kiri & Kolom Kanan</label>
                            <div id="match-pairs-0" class="match-pairs">
                                <div class="dd-item" data-pair-index="0">
                                    <div style="flex:1;">
                                        <label class="form-label">Kolom Kiri 1</label>
                                        <input type="text" name="questions[0][match_left][]" class="form-control">
                                    </div>
                                    <div style="flex:1;">
                                        <label class="form-label">Kolom Kanan (Pasangan) 1</label>
                                        <input type="text" name="questions[0][match_right][]" class="form-control">
                                    </div>
                                    <button type="button" onclick="removeMatchPair(0, 0)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                                </div>
                                <div class="dd-item" data-pair-index="1">
                                    <div style="flex:1;">
                                        <label class="form-label">Kolom Kiri 2</label>
                                        <input type="text" name="questions[0][match_left][]" class="form-control">
                                    </div>
                                    <div style="flex:1;">
                                        <label class="form-label">Kolom Kanan (Pasangan) 2</label>
                                        <input type="text" name="questions[0][match_right][]" class="form-control">
                                    </div>
                                    <button type="button" onclick="removeMatchPair(0, 1)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                                </div>
                            </div>
                            <button type="button" onclick="addMatchPair(0)" class="btn btn-outline mt-2"><i class="bx bx-plus"></i> Tambah Pasangan</button>
                            <input type="hidden" id="match_pairs_0" name="questions[0][match_pairs]" value="2">
                            <div class="form-text mt-2 text-info"><i class="bx bx-info-circle"></i> Siswa akan mencocokkan setiap item kiri dengan pasangannya di kanan.</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Penjelasan Jawaban (Opsional)</label>
                            <textarea name="questions[0][explanation]" class="form-control" rows="2" placeholder="Muncul setelah siswa selesai mengerjakan kuis"></textarea>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($questions as $idx => $q): 
                        $questionType = $q['question_type'] ?? 'multiple_choice';
                        $correctAnswer = $q['correct_answer'];
                        $questionData = json_decode($q['question_data'] ?? '', true);
                        $correctAnswers = [];
                        if ($questionType === 'multi_select') {
                            $correctAnswers = explode(',', $correctAnswer);
                        }
                    ?>
                        <div class="question-card" data-index="<?= $idx ?>">
                            <div class="question-header">
                                <h4 style="margin: 0;">Soal <span class="q-number"><?= $idx + 1 ?></span></h4>
                                <?php if ($idx > 0): ?>
                                    <button type="button" class="remove-question"><i class='bx bx-trash'></i> Hapus Soal</button>
                                <?php endif; ?>
                            </div>
                            
                            <div class="grid" style="grid-template-columns: 1fr 100px; gap: 16px;">
                                <div class="form-group">
                                    <label class="form-label">Tipe Soal</label>
                                    <select name="questions[<?= $idx ?>][question_type]" class="form-control question-type-select" data-question-index="<?= $idx ?>" onchange="toggleQuestionFields(<?= $idx ?>)">
                                        <option value="multiple_choice" <?= $questionType === 'multiple_choice' ? 'selected' : '' ?>>🎮 Pilihan Ganda (Satu Jawaban)</option>
                                        <option value="true_false" <?= $questionType === 'true_false' ? 'selected' : '' ?>>🎮 Benar / Salah</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Bobot (Poin)</label>
                                    <input type="number" name="questions[<?= $idx ?>][points]" class="form-control" value="<?= $q['points'] ?? 10 ?>" min="1" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Pertanyaan <span class="text-danger">*</span></label>
                                <textarea name="questions[<?= $idx ?>][question_text]" class="form-control" rows="3" required><?= htmlspecialchars($q['question_text']) ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Gambar Pertanyaan (Opsional)</label>
                                <?php if (!empty($q['question_image'])): ?>
                                    <div style="margin-bottom:8px;">
                                        <img src="<?= htmlspecialchars($q['question_image']) ?>" alt="Gambar Pertanyaan" style="max-width:100px; max-height:100px; border-radius:4px;">
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="questions[<?= $idx ?>][question_image]" class="form-control" accept="image/*">
                                <input type="hidden" name="questions[<?= $idx ?>][question_image_existing]" value="<?= htmlspecialchars($q['question_image'] ?? '') ?>">
                            </div>
                            
                            <!-- Multiple Choice / Multi Select -->
                            <div class="form-group mb-4 options-container" id="options-container-<?= $idx ?>" style="<?= in_array($questionType, ['drag_and_drop', 'true_false', 'categorize', 'match']) ? 'display:none;' : '' ?>">
                                <label class="form-label">Pilihan Jawaban <span class="text-danger">*</span></label>
                                
                                <?php foreach (['A', 'B', 'C', 'D'] as $opt): 
                                    $optKey = strtolower($opt);
                                    $optImageKey = $optKey . '_image';
                                ?>
                                <div class="option-row" style="flex-wrap: wrap;">
                                    <div class="option-label"><?= $opt ?></div>
                                    <input type="text" name="questions[<?= $idx ?>][option_<?= $optKey ?>]" class="form-control" style="margin: 0; flex: 1;" value="<?= htmlspecialchars($q['option_' . $optKey]) ?>">
                                    <div style="flex: 1; min-width: 200px;">
                                        <?php if (!empty($q[$optImageKey])): ?>
                                            <div style="margin-bottom:4px;">
                                                <img src="<?= htmlspecialchars($q[$optImageKey]) ?>" alt="Gambar Pilihan <?= $opt ?>" style="max-width:80px; max-height:80px; border-radius:4px;">
                                            </div>
                                        <?php endif; ?>
                                        <input type="file" name="questions[<?= $idx ?>][option_<?= $optKey ?>_image]" class="form-control" accept="image/*">
                                        <input type="hidden" name="questions[<?= $idx ?>][option_<?= $optKey ?>_image_existing]" value="<?= htmlspecialchars($q[$optImageKey] ?? '') ?>">
                                    </div>
                                    <input type="radio" name="questions[<?= $idx ?>][correct_answer]" value="<?= $opt ?>" class="correct-radio" <?= in_array($questionType, ['multiple_choice', 'dropdown']) && $correctAnswer == $opt ? 'checked' : '' ?> title="Tandai sebagai jawaban benar" style="<?= $questionType === 'multi_select' ? 'display:none;' : '' ?>">
                                    <input type="checkbox" name="questions[<?= $idx ?>][correct_answer][]" value="<?= $opt ?>" class="correct-checkbox" <?= $questionType === 'multi_select' && in_array($opt, $correctAnswers) ? 'checked' : '' ?> title="Tandai sebagai jawaban benar" style="<?= $questionType === 'multi_select' ? '' : 'display:none;' ?>">
                                </div>
                                <?php endforeach; ?>
                                
                                <div class="form-group form-check partial-score-container" id="partial-score-<?= $idx ?>" style="<?= $questionType === 'multi_select' ? '' : 'display:none;' ?> margin-top: 12px;">
                                    <input type="checkbox" id="allow_partial_<?= $idx ?>" name="questions[<?= $idx ?>][allow_partial_score]" value="1" <?= ($q['allow_partial_score'] ?? 0) ? 'checked' : '' ?>>
                                    <label for="allow_partial_<?= $idx ?>" style="font-weight: 500;">Izinkan skor parsial (untuk jawaban yang sebagian benar)</label>
                                </div>
                            </div>
                            
                            <!-- True/False -->
                            <div class="form-group mb-4 truefalse-container" id="truefalse-container-<?= $idx ?>" style="<?= $questionType === 'true_false' ? '' : 'display:none;' ?>">
                                <label class="form-label">Jawaban Benar <span class="text-danger">*</span></label>
                                <div class="grid grid-2">
                                    <div class="option-row">
                                        <div class="option-label">T</div>
                                        <span style="padding: 8px 12px; background: var(--bg-secondary); border-radius: var(--radius-sm);">Benar</span>
                                        <input type="radio" name="questions[<?= $idx ?>][correct_answer]" value="A" class="correct-radio" <?= $correctAnswer == 'A' ? 'checked' : '' ?> title="Tandai sebagai jawaban benar">
                                    </div>
                                    <div class="option-row">
                                        <div class="option-label">F</div>
                                        <span style="padding: 8px 12px; background: var(--bg-secondary); border-radius: var(--radius-sm);">Salah</span>
                                        <input type="radio" name="questions[<?= $idx ?>][correct_answer]" value="B" class="correct-radio" <?= $correctAnswer == 'B' ? 'checked' : '' ?> title="Tandai sebagai jawaban benar">
                                    </div>
                                </div>
                            </div>

                            <!-- Drag and Drop -->
                            <div class="form-group mb-4 drag-drop-container" id="drag-drop-container-<?= $idx ?>" style="<?= $questionType === 'drag_and_drop' ? '' : 'display:none;' ?>">
                                <label class="form-label">Pasangan Gambar & Jawaban</label>
                                <div id="dd-pairs-<?= $idx ?>" class="dd-pairs">
                                    <?php 
                                    $ddPairs = is_array($questionData) ? $questionData : [];
                                    if (empty($ddPairs)) {
                                        $ddPairs = [
                                            ['image' => '', 'answer' => ''],
                                            ['image' => '', 'answer' => '']
                                        ];
                                    }
                                    foreach ($ddPairs as $pairIdx => $pair):
                                    ?>
                                    <div class="dd-item" data-pair-index="<?= $pairIdx ?>">
                                        <div style="flex:1;">
                                            <label class="form-label">Gambar <?= $pairIdx + 1 ?></label>
                                            <?php if (!empty($pair['image'])): ?>
                                                <div style="margin-bottom:8px;">
                                                    <img src="<?= htmlspecialchars($pair['image']) ?>" alt="Gambar" style="max-width:100px; max-height:100px; border-radius:4px;">
                                                </div>
                                            <?php endif; ?>
                                            <input type="file" name="questions[<?= $idx ?>][dd_images][]" class="form-control" accept="image/*">
                                            <input type="hidden" name="questions[<?= $idx ?>][dd_existing_images][]" value="<?= htmlspecialchars($pair['image'] ?? '') ?>">
                                        </div>
                                        <div style="flex:1;">
                                            <label class="form-label">Jawaban <?= $pairIdx + 1 ?></label>
                                            <input type="text" name="questions[<?= $idx ?>][dd_answers][]" class="form-control" value="<?= htmlspecialchars($pair['answer'] ?? '') ?>">
                                        </div>
                                        <button type="button" onclick="removeDdPair(<?= $idx ?>, <?= $pairIdx ?>)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" onclick="addDdPair(<?= $idx ?>)" class="btn btn-outline mt-2"><i class="bx bx-plus"></i> Tambah Pasangan</button>
                                <input type="hidden" id="dd_pairs_<?= $idx ?>" name="questions[<?= $idx ?>][dd_pairs]" value="<?= count($ddPairs) ?>">
                                <div class="form-text mt-2 text-info">
                                    <i class="bx bx-info-circle"></i> Tambahkan pasangan gambar dan jawaban yang sesuai!
                                </div>
                            </div>

                            <!-- Categorize -->
                            <?php
                                $catCategories = ($questionType === 'categorize' && is_array($questionData) && !empty($questionData['categories'])) ? $questionData['categories'] : [];
                                $catItems = ($questionType === 'categorize' && is_array($questionData) && !empty($questionData['items'])) ? $questionData['items'] : [];
                                if (empty($catItems)) { $catItems = [['text' => '', 'category' => null], ['text' => '', 'category' => null]]; }
                            ?>
                            <div class="form-group mb-4 categorize-container" id="categorize-container-<?= $idx ?>" style="<?= $questionType === 'categorize' ? '' : 'display:none;' ?>">
                                <label class="form-label">Daftar Kategori (pisahkan dengan koma) <span class="text-danger">*</span></label>
                                <input type="text" name="questions[<?= $idx ?>][cat_categories]" class="form-control" value="<?= htmlspecialchars(implode(', ', $catCategories)) ?>" placeholder="Contoh: Alat Jahit, Bahan Jahit" oninput="refreshCatSelects(<?= $idx ?>)">
                                <label class="form-label mt-3">Item & Kategori yang Sesuai</label>
                                <div id="cat-items-<?= $idx ?>" class="cat-items">
                                    <?php foreach ($catItems as $itemIdx => $item):
                                        $itemCatName = '';
                                        if (isset($item['category']) && isset($catCategories[$item['category']])) {
                                            $itemCatName = $catCategories[$item['category']];
                                        }
                                    ?>
                                    <div class="dd-item" data-item-index="<?= $itemIdx ?>">
                                        <div style="flex:1;">
                                            <label class="form-label">Nama Item <?= $itemIdx + 1 ?></label>
                                            <input type="text" name="questions[<?= $idx ?>][cat_items][]" class="form-control" value="<?= htmlspecialchars($item['text'] ?? '') ?>">
                                        </div>
                                        <div style="flex:1;">
                                            <label class="form-label">Kategori</label>
                                            <select name="questions[<?= $idx ?>][cat_item_category][]" class="form-control cat-select" data-selected="<?= htmlspecialchars($itemCatName) ?>"></select>
                                        </div>
                                        <button type="button" onclick="removeCatItem(<?= $idx ?>, <?= $itemIdx ?>)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" onclick="addCatItem(<?= $idx ?>)" class="btn btn-outline mt-2"><i class="bx bx-plus"></i> Tambah Item</button>
                                <input type="hidden" id="cat_items_<?= $idx ?>" name="questions[<?= $idx ?>][cat_item_count]" value="<?= count($catItems) ?>">
                                <div class="form-text mt-2 text-info"><i class="bx bx-info-circle"></i> Isi kategori dulu, lalu pilih kategori untuk tiap item.</div>
                            </div>

                            <!-- Match -->
                            <?php
                                $matchLeft = ($questionType === 'match' && is_array($questionData) && !empty($questionData['left'])) ? $questionData['left'] : ['', ''];
                                $matchRight = ($questionType === 'match' && is_array($questionData) && !empty($questionData['right'])) ? $questionData['right'] : ['', ''];
                            ?>
                            <div class="form-group mb-4 match-container" id="match-container-<?= $idx ?>" style="<?= $questionType === 'match' ? '' : 'display:none;' ?>">
                                <label class="form-label">Pasangan Kolom Kiri & Kolom Kanan</label>
                                <div id="match-pairs-<?= $idx ?>" class="match-pairs">
                                    <?php foreach ($matchLeft as $pairIdx => $leftVal): ?>
                                    <div class="dd-item" data-pair-index="<?= $pairIdx ?>">
                                        <div style="flex:1;">
                                            <label class="form-label">Kolom Kiri <?= $pairIdx + 1 ?></label>
                                            <input type="text" name="questions[<?= $idx ?>][match_left][]" class="form-control" value="<?= htmlspecialchars($leftVal) ?>">
                                        </div>
                                        <div style="flex:1;">
                                            <label class="form-label">Kolom Kanan (Pasangan) <?= $pairIdx + 1 ?></label>
                                            <input type="text" name="questions[<?= $idx ?>][match_right][]" class="form-control" value="<?= htmlspecialchars($matchRight[$pairIdx] ?? '') ?>">
                                        </div>
                                        <button type="button" onclick="removeMatchPair(<?= $idx ?>, <?= $pairIdx ?>)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" onclick="addMatchPair(<?= $idx ?>)" class="btn btn-outline mt-2"><i class="bx bx-plus"></i> Tambah Pasangan</button>
                                <input type="hidden" id="match_pairs_<?= $idx ?>" name="questions[<?= $idx ?>][match_pairs]" value="<?= count($matchLeft) ?>">
                                <div class="form-text mt-2 text-info"><i class="bx bx-info-circle"></i> Siswa akan mencocokkan setiap item kiri dengan pasangannya di kanan.</div>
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
                        <label for="passing_score" class="form-label">Nilai Minimal Kelulusan (%)</label>
                        <input type="number" id="passing_score" name="passing_score" class="form-control" min="1" max="100" placeholder="Default: 70" value="<?= $quiz['passing_score'] ?? 70 ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="max_attempts" class="form-label">Batas Maksimal Percobaan</label>
                        <input type="number" id="max_attempts" name="max_attempts" class="form-control" min="1" placeholder="Kosongkan untuk tanpa batas" value="<?= $quiz['max_attempts'] ?? 3 ?>">
                    </div>
                    
                    <div class="form-group" style="background: rgba(108,204,255,0.05); padding: 12px; border-radius: 8px; border: 1px solid rgba(108,204,255,0.2);">
                        <label class="form-label" style="color: #38bdf8;"><i class='bx bx-time'></i> Pengaturan Waktu Mini Game</label>
                        <div class="grid grid-2" style="gap: 12px; margin-top: 8px;">
                            <div>
                                <label for="game_reading_time" class="form-label" style="font-size: 12px;">Waktu Baca Soal (detik)</label>
                                <input type="number" id="game_reading_time" name="game_reading_time" class="form-control" min="1" value="<?= htmlspecialchars($quiz['game_reading_time'] ?? 5) ?>">
                            </div>
                            <div>
                                <label for="game_answer_time" class="form-label" style="font-size: 12px;">Waktu Pilih Jawab (detik)</label>
                                <input type="number" id="game_answer_time" name="game_answer_time" class="form-control" min="1" value="<?= htmlspecialchars($quiz['game_answer_time'] ?? 10) ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group form-check">
                        <input type="checkbox" id="shuffle_questions" name="shuffle_questions" value="1" <?= ($quiz['shuffle_questions'] ?? 0) ? 'checked' : '' ?>>
                        <label for="shuffle_questions" style="font-weight: 500;">Acak Soal</label>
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
    // Initialize all existing questions
    const initialCards = document.querySelectorAll('.question-card');
    initialCards.forEach((card, index) => {
        toggleQuestionFields(index);
        const qType = document.querySelector(`select[data-question-index="${index}"]`)?.value;
        if (qType === 'categorize') {
            refreshCatSelects(index);
        }
    });
    
    const container = document.getElementById('questions-container');
    const addBtn = document.getElementById('add-question-btn');
    let questionIndex = <?= empty($questions) ? 1 : count($questions) ?>;
    
    addBtn.addEventListener('click', function() {
        const html = `
        <div class="question-card" data-index="${questionIndex}">
            <div class="question-header">
                <h4 style="margin: 0;">Soal <span class="q-number">${questionIndex + 1}</span></h4>
                <button type="button" class="remove-question"><i class="bx bx-trash"></i> Hapus Soal</button>
            </div>
            
            <div class="grid" style="grid-template-columns: 1fr 100px; gap: 16px;">
                <div class="form-group">
                    <label class="form-label">Tipe Soal</label>
                    <select name="questions[${questionIndex}][question_type]" class="form-control question-type-select" data-question-index="${questionIndex}" onchange="toggleQuestionFields(${questionIndex})">
                        <option value="multiple_choice">🎮 Pilihan Ganda (Satu Jawaban)</option>
                        <option value="true_false">🎮 Benar / Salah</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Bobot (Poin)</label>
                    <input type="number" name="questions[${questionIndex}][points]" class="form-control" value="10" min="1" required>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Pertanyaan <span class="text-danger">*</span></label>
                <textarea name="questions[${questionIndex}][question_text]" class="form-control" rows="3" required></textarea>
            </div>
            
            <!-- Multiple Choice / Multi Select -->
            <div class="form-group mb-4 options-container" id="options-container-${questionIndex}">
                <label class="form-label">Pilihan Jawaban <span class="text-danger">*</span></label>
                
                <div class="option-row">
                    <div class="option-label">A</div>
                    <input type="text" name="questions[${questionIndex}][option_a]" class="form-control" style="margin: 0;">
                    <input type="radio" name="questions[${questionIndex}][correct_answer]" value="A" class="correct-radio" title="Tandai sebagai jawaban benar">
                    <input type="checkbox" name="questions[${questionIndex}][correct_answer][]" value="A" class="correct-checkbox" style="display:none;" title="Tandai sebagai jawaban benar">
                </div>
                
                <div class="option-row">
                    <div class="option-label">B</div>
                    <input type="text" name="questions[${questionIndex}][option_b]" class="form-control" style="margin: 0;">
                    <input type="radio" name="questions[${questionIndex}][correct_answer]" value="B" class="correct-radio" title="Tandai sebagai jawaban benar">
                    <input type="checkbox" name="questions[${questionIndex}][correct_answer][]" value="B" class="correct-checkbox" style="display:none;" title="Tandai sebagai jawaban benar">
                </div>
                
                <div class="option-row">
                    <div class="option-label">C</div>
                    <input type="text" name="questions[${questionIndex}][option_c]" class="form-control" style="margin: 0;">
                    <input type="radio" name="questions[${questionIndex}][correct_answer]" value="C" class="correct-radio" title="Tandai sebagai jawaban benar">
                    <input type="checkbox" name="questions[${questionIndex}][correct_answer][]" value="C" class="correct-checkbox" style="display:none;" title="Tandai sebagai jawaban benar">
                </div>
                
                <div class="option-row">
                    <div class="option-label">D</div>
                    <input type="text" name="questions[${questionIndex}][option_d]" class="form-control" style="margin: 0;">
                    <input type="radio" name="questions[${questionIndex}][correct_answer]" value="D" class="correct-radio" title="Tandai sebagai jawaban benar">
                    <input type="checkbox" name="questions[${questionIndex}][correct_answer][]" value="D" class="correct-checkbox" style="display:none;" title="Tandai sebagai jawaban benar">
                </div>
                
                <div class="form-group form-check partial-score-container" id="partial-score-${questionIndex}" style="display:none; margin-top: 12px;">
                    <input type="checkbox" id="allow_partial_${questionIndex}" name="questions[${questionIndex}][allow_partial_score]" value="1">
                    <label for="allow_partial_${questionIndex}" style="font-weight: 500;">Izinkan skor parsial (untuk jawaban yang sebagian benar)</label>
                </div>
            </div>
            
            <!-- True/False -->
            <div class="form-group mb-4 truefalse-container" id="truefalse-container-${questionIndex}" style="display:none;">
                <label class="form-label">Jawaban Benar <span class="text-danger">*</span></label>
                <div class="grid grid-2">
                    <div class="option-row">
                        <div class="option-label">T</div>
                        <span style="padding: 8px 12px; background: var(--bg-secondary); border-radius: var(--radius-sm);">Benar</span>
                        <input type="radio" name="questions[${questionIndex}][correct_answer]" value="A" class="correct-radio" title="Tandai sebagai jawaban benar">
                    </div>
                    <div class="option-row">
                        <div class="option-label">F</div>
                        <span style="padding: 8px 12px; background: var(--bg-secondary); border-radius: var(--radius-sm);">Salah</span>
                        <input type="radio" name="questions[${questionIndex}][correct_answer]" value="B" class="correct-radio" title="Tandai sebagai jawaban benar">
                    </div>
                </div>
                <input type="hidden" name="questions[${questionIndex}][option_a]" value="Benar">
                <input type="hidden" name="questions[${questionIndex}][option_b]" value="Salah">
                <input type="hidden" name="questions[${questionIndex}][option_c]" value="">
                <input type="hidden" name="questions[${questionIndex}][option_d]" value="">
            </div>

            <!-- Drag and Drop -->
            <div class="form-group mb-4 drag-drop-container" id="drag-drop-container-${questionIndex}" style="display:none;">
                <label class="form-label">Pasangan Gambar & Jawaban</label>
                <div id="dd-pairs-${questionIndex}" class="dd-pairs">
                    <div class="dd-item" data-pair-index="0">
                        <div style="flex:1;">
                            <label class="form-label">Gambar 1</label>
                            <input type="file" name="questions[${questionIndex}][dd_images][]" class="form-control" accept="image/*">
                        </div>
                        <div style="flex:1;">
                            <label class="form-label">Jawaban 1</label>
                            <input type="text" name="questions[${questionIndex}][dd_answers][]" class="form-control">
                        </div>
                        <button type="button" onclick="removeDdPair(${questionIndex}, 0)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                    </div>
                    <div class="dd-item" data-pair-index="1">
                        <div style="flex:1;">
                            <label class="form-label">Gambar 2</label>
                            <input type="file" name="questions[${questionIndex}][dd_images][]" class="form-control" accept="image/*">
                        </div>
                        <div style="flex:1;">
                            <label class="form-label">Jawaban 2</label>
                            <input type="text" name="questions[${questionIndex}][dd_answers][]" class="form-control">
                        </div>
                        <button type="button" onclick="removeDdPair(${questionIndex}, 1)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                    </div>
                </div>
                <button type="button" onclick="addDdPair(${questionIndex})" class="btn btn-outline mt-2"><i class="bx bx-plus"></i> Tambah Pasangan</button>
                <input type="hidden" id="dd_pairs_${questionIndex}" name="questions[${questionIndex}][dd_pairs]" value="2">
                <div class="form-text mt-2 text-info">
                    <i class="bx bx-info-circle"></i> Tambahkan pasangan gambar dan jawaban yang sesuai!
                </div>
            </div>

            <!-- Categorize -->
            <div class="form-group mb-4 categorize-container" id="categorize-container-${questionIndex}" style="display:none;">
                <label class="form-label">Daftar Kategori (pisahkan dengan koma) <span class="text-danger">*</span></label>
                <input type="text" name="questions[${questionIndex}][cat_categories]" class="form-control" placeholder="Contoh: Alat Jahit, Bahan Jahit" oninput="refreshCatSelects(${questionIndex})">
                <label class="form-label mt-3">Item & Kategori yang Sesuai</label>
                <div id="cat-items-${questionIndex}" class="cat-items">
                    <div class="dd-item" data-item-index="0">
                        <div style="flex:1;">
                            <label class="form-label">Nama Item 1</label>
                            <input type="text" name="questions[${questionIndex}][cat_items][]" class="form-control">
                        </div>
                        <div style="flex:1;">
                            <label class="form-label">Kategori</label>
                            <select name="questions[${questionIndex}][cat_item_category][]" class="form-control cat-select"></select>
                        </div>
                        <button type="button" onclick="removeCatItem(${questionIndex}, 0)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                    </div>
                    <div class="dd-item" data-item-index="1">
                        <div style="flex:1;">
                            <label class="form-label">Nama Item 2</label>
                            <input type="text" name="questions[${questionIndex}][cat_items][]" class="form-control">
                        </div>
                        <div style="flex:1;">
                            <label class="form-label">Kategori</label>
                            <select name="questions[${questionIndex}][cat_item_category][]" class="form-control cat-select"></select>
                        </div>
                        <button type="button" onclick="removeCatItem(${questionIndex}, 1)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                    </div>
                </div>
                <button type="button" onclick="addCatItem(${questionIndex})" class="btn btn-outline mt-2"><i class="bx bx-plus"></i> Tambah Item</button>
                <input type="hidden" id="cat_items_${questionIndex}" name="questions[${questionIndex}][cat_item_count]" value="2">
                <div class="form-text mt-2 text-info"><i class="bx bx-info-circle"></i> Isi kategori dulu, lalu pilih kategori untuk tiap item.</div>
            </div>

            <!-- Match -->
            <div class="form-group mb-4 match-container" id="match-container-${questionIndex}" style="display:none;">
                <label class="form-label">Pasangan Kolom Kiri & Kolom Kanan</label>
                <div id="match-pairs-${questionIndex}" class="match-pairs">
                    <div class="dd-item" data-pair-index="0">
                        <div style="flex:1;">
                            <label class="form-label">Kolom Kiri 1</label>
                            <input type="text" name="questions[${questionIndex}][match_left][]" class="form-control">
                        </div>
                        <div style="flex:1;">
                            <label class="form-label">Kolom Kanan (Pasangan) 1</label>
                            <input type="text" name="questions[${questionIndex}][match_right][]" class="form-control">
                        </div>
                        <button type="button" onclick="removeMatchPair(${questionIndex}, 0)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                    </div>
                    <div class="dd-item" data-pair-index="1">
                        <div style="flex:1;">
                            <label class="form-label">Kolom Kiri 2</label>
                            <input type="text" name="questions[${questionIndex}][match_left][]" class="form-control">
                        </div>
                        <div style="flex:1;">
                            <label class="form-label">Kolom Kanan (Pasangan) 2</label>
                            <input type="text" name="questions[${questionIndex}][match_right][]" class="form-control">
                        </div>
                        <button type="button" onclick="removeMatchPair(${questionIndex}, 1)" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
                    </div>
                </div>
                <button type="button" onclick="addMatchPair(${questionIndex})" class="btn btn-outline mt-2"><i class="bx bx-plus"></i> Tambah Pasangan</button>
                <input type="hidden" id="match_pairs_${questionIndex}" name="questions[${questionIndex}][match_pairs]" value="2">
                <div class="form-text mt-2 text-info"><i class="bx bx-info-circle"></i> Siswa akan mencocokkan setiap item kiri dengan pasangannya di kanan.</div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Penjelasan Jawaban (Opsional)</label>
                <textarea name="questions[${questionIndex}][explanation]" class="form-control" rows="2"></textarea>
            </div>
        </div>
        `;
        
        container.insertAdjacentHTML('beforeend', html);
        toggleQuestionFields(questionIndex);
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

function toggleQuestionFields(index) {
    const select = document.querySelector(`select[data-question-index="${index}"]`);
    const type = select.value;
    const optionsContainer = document.getElementById(`options-container-${index}`);
    const truefalseContainer = document.getElementById(`truefalse-container-${index}`);
    const dragDropContainer = document.getElementById(`drag-drop-container-${index}`);
    const categorizeContainer = document.getElementById(`categorize-container-${index}`);
    const matchContainer = document.getElementById(`match-container-${index}`);
    const partialScoreContainer = document.getElementById(`partial-score-${index}`);
    const radios = optionsContainer?.querySelectorAll('.correct-radio') || [];
    const checkboxes = optionsContainer?.querySelectorAll('.correct-checkbox') || [];
    const optionInputs = optionsContainer?.querySelectorAll('input[type="text"]') || [];
    const truefalseRadios = truefalseContainer?.querySelectorAll('.correct-radio') || [];

    optionsContainer.style.display = 'none';
    truefalseContainer.style.display = 'none';
    dragDropContainer.style.display = 'none';
    if (categorizeContainer) categorizeContainer.style.display = 'none';
    if (matchContainer) matchContainer.style.display = 'none';
    partialScoreContainer.style.display = 'none';
    optionInputs.forEach(input => { input.required = false; });
    radios.forEach(r => { r.style.display = 'none'; r.required = false; });
    checkboxes.forEach(c => { c.style.display = 'none'; c.required = false; });
    truefalseRadios.forEach(r => { r.required = false; });

    if (type === 'multiple_choice' || type === 'dropdown') {
        optionsContainer.style.display = 'block';
        optionInputs.forEach(input => { input.required = true; });
        radios.forEach(r => { r.style.display = 'block'; r.required = true; });
    } else if (type === 'multi_select') {
        optionsContainer.style.display = 'block';
        partialScoreContainer.style.display = 'block';
        optionInputs.forEach(input => { input.required = true; });
        radios.forEach(r => { r.style.display = 'none'; });
        checkboxes.forEach(c => { c.style.display = 'block'; });
    } else if (type === 'true_false') {
        truefalseContainer.style.display = 'block';
        truefalseRadios.forEach(r => { r.required = true; });
    } else if (type === 'drag_and_drop') {
        dragDropContainer.style.display = 'block';
    } else if (type === 'categorize') {
        if (categorizeContainer) categorizeContainer.style.display = 'block';
    } else if (type === 'match') {
        if (matchContainer) matchContainer.style.display = 'block';
    }
}

function refreshCatSelects(qIndex) {
    const catInput = document.querySelector(`input[name="questions[${qIndex}][cat_categories]"]`);
    const cats = catInput.value.split(',').map(c => c.trim()).filter(c => c.length > 0);
    const selects = document.querySelectorAll(`#cat-items-${qIndex} .cat-select`);
    selects.forEach(sel => {
        const prevValue = sel.value || sel.getAttribute('data-selected') || '';
        sel.innerHTML = '';
        cats.forEach(cat => {
            const opt = document.createElement('option');
            opt.value = cat;
            opt.text = cat;
            sel.appendChild(opt);
        });
        if (cats.includes(prevValue)) sel.value = prevValue;
    });
}

function addCatItem(qIndex) {
    const itemsContainer = document.getElementById(`cat-items-${qIndex}`);
    const countInput = document.getElementById(`cat_items_${qIndex}`);
    let itemIndex = parseInt(countInput.value);
    const html = `
        <div class="dd-item" data-item-index="${itemIndex}">
            <div style="flex:1;">
                <label class="form-label">Nama Item ${itemIndex + 1}</label>
                <input type="text" name="questions[${qIndex}][cat_items][]" class="form-control">
            </div>
            <div style="flex:1;">
                <label class="form-label">Kategori</label>
                <select name="questions[${qIndex}][cat_item_category][]" class="form-control cat-select"></select>
            </div>
            <button type="button" onclick="removeCatItem(${qIndex}, ${itemIndex})" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
        </div>
    `;
    itemsContainer.insertAdjacentHTML('beforeend', html);
    countInput.value = itemIndex + 1;
    refreshCatSelects(qIndex);
}

function removeCatItem(qIndex, iIndex) {
    const itemsContainer = document.getElementById(`cat-items-${qIndex}`);
    const item = itemsContainer.querySelector(`[data-item-index="${iIndex}"]`);
    if (item) item.remove();
}

function addMatchPair(qIndex) {
    const pairsContainer = document.getElementById(`match-pairs-${qIndex}`);
    const pairCountInput = document.getElementById(`match_pairs_${qIndex}`);
    let pairIndex = parseInt(pairCountInput.value);
    const html = `
        <div class="dd-item" data-pair-index="${pairIndex}">
            <div style="flex:1;">
                <label class="form-label">Kolom Kiri ${pairIndex + 1}</label>
                <input type="text" name="questions[${qIndex}][match_left][]" class="form-control">
            </div>
            <div style="flex:1;">
                <label class="form-label">Kolom Kanan (Pasangan) ${pairIndex + 1}</label>
                <input type="text" name="questions[${qIndex}][match_right][]" class="form-control">
            </div>
            <button type="button" onclick="removeMatchPair(${qIndex}, ${pairIndex})" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
        </div>
    `;
    pairsContainer.insertAdjacentHTML('beforeend', html);
    pairCountInput.value = pairIndex + 1;
}

function removeMatchPair(qIndex, pIndex) {
    const pairsContainer = document.getElementById(`match-pairs-${qIndex}`);
    const pair = pairsContainer.querySelector(`[data-pair-index="${pIndex}"]`);
    if (pair) pair.remove();
}

function addDdPair(qIndex) {
    const pairsContainer = document.getElementById(`dd-pairs-${qIndex}`);
    const pairCountInput = document.getElementById(`dd_pairs_${qIndex}`);
    let pairIndex = parseInt(pairCountInput.value);
    const html = `
        <div class="dd-item" data-pair-index="${pairIndex}">
            <div style="flex:1;">
                <label class="form-label">Gambar ${pairIndex + 1}</label>
                <input type="file" name="questions[${qIndex}][dd_images][]" class="form-control" accept="image/*">
            </div>
            <div style="flex:1;">
                <label class="form-label">Jawaban ${pairIndex + 1}</label>
                <input type="text" name="questions[${qIndex}][dd_answers][]" class="form-control">
            </div>
            <button type="button" onclick="removeDdPair(${qIndex}, ${pairIndex})" class="btn btn-outline-danger" style="height: fit-content;"><i class="bx bx-trash"></i></button>
        </div>
    `;
    pairsContainer.insertAdjacentHTML('beforeend', html);
    pairCountInput.value = parseInt(pairCountInput.value) + 1;
}

function removeDdPair(qIndex, pIndex) {
    const pairsContainer = document.getElementById(`dd-pairs-${qIndex}`);
    const pair = pairsContainer.querySelector(`[data-pair-index="${pIndex}"]`);
    if (pair) {
        pair.remove();
    }
}
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
