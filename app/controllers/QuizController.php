<?php
/**
 * QuizController
 */
require_once dirname(__DIR__) . '/config/app.php';
require_once APP_PATH . '/models/Quiz.php';
require_once APP_PATH . '/models/Question.php';
require_once APP_PATH . '/models/QuizResult.php';
require_once APP_PATH . '/models/LearningHistory.php';
require_once APP_PATH . '/controllers/AuthController.php';

class QuizController {

    /**
     * Handle file upload for drag-and-drop images
     */
    private static function uploadImage($file) {
        // Ensure uploads directory exists
        $uploadDir = dirname(dirname(__DIR__)) . '/uploads/quiz_images';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($fileInfo, $file['tmp_name']);
        finfo_close($fileInfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            return null;
        }
        
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('quiz_img_', true) . '.' . $extension;
        $filepath = $uploadDir . '/' . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return '/uploads/quiz_images/' . $filename;
        }
        
        return null;
    }

    /**
     * Create new quiz (Teacher/Admin)
     */
    public static function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $title = sanitize($_POST['title'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $module_id = !empty($_POST['module_id']) ? intval($_POST['module_id']) : null;
        $time_limit = !empty($_POST['time_limit']) ? intval($_POST['time_limit']) : null;
        $max_attempts = !empty($_POST['max_attempts']) ? intval($_POST['max_attempts']) : 3;
        $passing_score = !empty($_POST['passing_score']) ? intval($_POST['passing_score']) : 70;
        $shuffle_questions = isset($_POST['shuffle_questions']) ? 1 : 0;
        $game_reading_time = isset($_POST['game_reading_time']) ? intval($_POST['game_reading_time']) : 5;
        $game_answer_time = isset($_POST['game_answer_time']) ? intval($_POST['game_answer_time']) : 10;
        
        $csrf = $_POST['csrf_token'] ?? '';
        
        if (!verifyCsrf($csrf)) {
            setFlash('danger', 'Token keamanan tidak valid.');
            redirectBack();
        }
        
        if (empty($title)) {
            setFlash('danger', 'Judul kuis harus diisi.');
            redirectBack();
        }
        
        $user = currentUser();
        
        $quizId = Quiz::create([
            'module_id' => $module_id,
            'title' => $title,
            'description' => $description,
            'time_limit' => $time_limit,
            'teacher_id' => $user['id'],
            'max_attempts' => $max_attempts,
            'passing_score' => $passing_score,
            'shuffle_questions' => $shuffle_questions,
            'is_published' => isset($_POST['is_published']) ? 1 : 0,
            'game_reading_time' => $game_reading_time,
            'game_answer_time' => $game_answer_time
        ]);
        
        if ($quizId) {
            // Process questions if provided
            if (isset($_POST['questions']) && is_array($_POST['questions'])) {
                $orderNum = 0;
                foreach ($_POST['questions'] as $qIndex => $q) {
                    if (empty($q['question_text'])) continue;
                    
                    $questionType = sanitize($q['question_type'] ?? 'multiple_choice');
                    $questionData = null;
                    $correctAnswer = '';
                    
                    // Handle drag-and-drop questions specially
                    if ($questionType === 'drag_and_drop') {
                        $ddAnswers = isset($q['dd_answers']) && is_array($q['dd_answers']) ? $q['dd_answers'] : [];
                        $ddExistingImages = isset($q['dd_existing_images']) && is_array($q['dd_existing_images']) ? $q['dd_existing_images'] : [];
                        
                        $pairs = [];
                        foreach ($ddAnswers as $pairIndex => $answer) {
                            $imagePath = $ddExistingImages[$pairIndex] ?? null;
                            if (isset($_FILES['questions']['tmp_name'][$qIndex]['dd_images'][$pairIndex]) && 
                                isset($_FILES['questions']['error'][$qIndex]['dd_images'][$pairIndex]) &&
                                $_FILES['questions']['error'][$qIndex]['dd_images'][$pairIndex] === UPLOAD_ERR_OK) {
                                
                                $file = [
                                    'tmp_name' => $_FILES['questions']['tmp_name'][$qIndex]['dd_images'][$pairIndex],
                                    'name' => $_FILES['questions']['name'][$qIndex]['dd_images'][$pairIndex],
                                    'error' => $_FILES['questions']['error'][$qIndex]['dd_images'][$pairIndex]
                                ];
                                $newImagePath = self::uploadImage($file);
                                if ($newImagePath) {
                                    $imagePath = $newImagePath;
                                }
                            }
                            
                            if (!empty($answer) || !empty($imagePath)) {
                                $pairs[] = [
                                    'image' => $imagePath,
                                    'answer' => sanitize($answer)
                                ];
                            }
                        }
                        
                        $questionData = json_encode($pairs);
                    } else if ($questionType === 'categorize') {
                        $categories = isset($q['cat_categories']) ? array_values(array_filter(array_map('trim', explode(',', $q['cat_categories'])))) : [];
                        $itemTexts = isset($q['cat_items']) && is_array($q['cat_items']) ? $q['cat_items'] : [];
                        $itemCats = isset($q['cat_item_category']) && is_array($q['cat_item_category']) ? $q['cat_item_category'] : [];
                        $items = [];
                        foreach ($itemTexts as $i => $text) {
                            if (empty(trim($text))) continue;
                            $catName = trim($itemCats[$i] ?? '');
                            $catIndex = array_search($catName, $categories);
                            $items[] = [
                                'text' => sanitize($text),
                                'category' => $catIndex !== false ? (int)$catIndex : null
                            ];
                        }
                        $questionData = json_encode(['categories' => array_map('sanitize', $categories), 'items' => $items]);
                    } else if ($questionType === 'match') {
                        $left = isset($q['match_left']) && is_array($q['match_left']) ? $q['match_left'] : [];
                        $right = isset($q['match_right']) && is_array($q['match_right']) ? $q['match_right'] : [];
                        $leftClean = [];
                        $rightClean = [];
                        foreach ($left as $i => $l) {
                            if (empty(trim($l)) && empty(trim($right[$i] ?? ''))) continue;
                            $leftClean[] = sanitize($l);
                            $rightClean[] = sanitize($right[$i] ?? '');
                        }
                        $questionData = json_encode(['left' => $leftClean, 'right' => $rightClean]);
                    } else {
                        // Handle other question types
                        $questionData = isset($q['question_data']) ? json_encode($q['question_data']) : null;
                        
                        if ($questionType === 'multi_select') {
                            $correctAnswers = isset($q['correct_answer']) && is_array($q['correct_answer']) 
                                ? array_map('sanitize', $q['correct_answer']) 
                                : [];
                            $correctAnswer = implode(',', $correctAnswers);
                        } else {
                            $correctAnswer = sanitize($q['correct_answer'] ?? '');
                        }
                    }
                    
                    if ($questionType === 'true_false') {
                        $q['option_a'] = 'Benar';
                        $q['option_b'] = 'Salah';
                        $q['option_c'] = '';
                        $q['option_d'] = '';
                    }
                    
                    $allowPartial = isset($q['allow_partial_score']) ? 1 : 0;
                    
                    // Process question image upload
                    $questionImagePath = $q['question_image_existing'] ?? null;
                    if (isset($_FILES['questions']['tmp_name'][$qIndex]['question_image']) && 
                        isset($_FILES['questions']['error'][$qIndex]['question_image']) &&
                        $_FILES['questions']['error'][$qIndex]['question_image'] === UPLOAD_ERR_OK) {
                        $file = [
                            'tmp_name' => $_FILES['questions']['tmp_name'][$qIndex]['question_image'],
                            'name' => $_FILES['questions']['name'][$qIndex]['question_image'],
                            'error' => $_FILES['questions']['error'][$qIndex]['question_image']
                        ];
                        $newImagePath = self::uploadImage($file);
                        if ($newImagePath) {
                            $questionImagePath = $newImagePath;
                        }
                    }
                    
                    // Process option images upload
                    $optionImages = [
                        'a' => $q['option_a_image_existing'] ?? null,
                        'b' => $q['option_b_image_existing'] ?? null,
                        'c' => $q['option_c_image_existing'] ?? null,
                        'd' => $q['option_d_image_existing'] ?? null
                    ];
                    
                    foreach ($optionImages as $opt => $existingPath) {
                        if (isset($_FILES['questions']['tmp_name'][$qIndex]["option_{$opt}_image"]) && 
                            isset($_FILES['questions']['error'][$qIndex]["option_{$opt}_image"]) &&
                            $_FILES['questions']['error'][$qIndex]["option_{$opt}_image"] === UPLOAD_ERR_OK) {
                            $file = [
                                'tmp_name' => $_FILES['questions']['tmp_name'][$qIndex]["option_{$opt}_image"],
                                'name' => $_FILES['questions']['name'][$qIndex]["option_{$opt}_image"],
                                'error' => $_FILES['questions']['error'][$qIndex]["option_{$opt}_image"]
                            ];
                            $newImagePath = self::uploadImage($file);
                            if ($newImagePath) {
                                $optionImages[$opt] = $newImagePath;
                            }
                        }
                    }
                    
                    Question::create([
                        'quiz_id' => $quizId,
                        'question_text' => sanitize($q['question_text']),
                        'question_image' => $questionImagePath,
                        'question_type' => $questionType,
                        'question_data' => $questionData,
                        'option_a' => sanitize($q['option_a'] ?? ''),
                        'option_a_image' => $optionImages['a'],
                        'option_b' => sanitize($q['option_b'] ?? ''),
                        'option_b_image' => $optionImages['b'],
                        'option_c' => sanitize($q['option_c'] ?? ''),
                        'option_c_image' => $optionImages['c'],
                        'option_d' => sanitize($q['option_d'] ?? ''),
                        'option_d_image' => $optionImages['d'],
                        'correct_answer' => $correctAnswer,
                        'allow_partial_score' => $allowPartial,
                        'explanation' => sanitize($q['explanation'] ?? ''),
                        'points' => !empty($q['points']) ? intval($q['points']) : 10,
                        'order_num' => $orderNum++
                    ]);
                }
            }
            
            setFlash('success', 'Kuis berhasil dibuat.');
            redirect('/public/quiz/manage.php');
        } else {
            setFlash('danger', 'Gagal membuat kuis.');
            redirectBack();
        }
    }
    
    /**
     * Update existing quiz (Teacher/Admin)
     */
    public static function update($quizId) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $title = sanitize($_POST['title'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $module_id = !empty($_POST['module_id']) ? intval($_POST['module_id']) : null;
        $time_limit = !empty($_POST['time_limit']) ? intval($_POST['time_limit']) : null;
        $max_attempts = !empty($_POST['max_attempts']) ? intval($_POST['max_attempts']) : 3;
        $passing_score = !empty($_POST['passing_score']) ? intval($_POST['passing_score']) : 70;
        $shuffle_questions = isset($_POST['shuffle_questions']) ? 1 : 0;
        $game_reading_time = isset($_POST['game_reading_time']) ? intval($_POST['game_reading_time']) : 5;
        $game_answer_time = isset($_POST['game_answer_time']) ? intval($_POST['game_answer_time']) : 10;
        
        $csrf = $_POST['csrf_token'] ?? '';
        
        if (!verifyCsrf($csrf)) {
            setFlash('danger', 'Token keamanan tidak valid.');
            redirectBack();
        }
        
        if (empty($title)) {
            setFlash('danger', 'Judul kuis harus diisi.');
            redirectBack();
        }
        
        $user = currentUser();
        $quiz = Quiz::find($quizId);
        
        if (!$quiz || ($quiz['teacher_id'] != $user['id'])) {
            setFlash('danger', 'Anda tidak memiliki izin untuk mengedit kuis ini.');
            redirectBack();
        }
        
        $updateData = [
            'module_id' => $module_id,
            'title' => $title,
            'description' => $description,
            'time_limit' => $time_limit,
            'max_attempts' => $max_attempts,
            'passing_score' => $passing_score,
            'shuffle_questions' => $shuffle_questions,
            'is_published' => isset($_POST['is_published']) ? 1 : 0,
            'game_reading_time' => $game_reading_time,
            'game_answer_time' => $game_answer_time
        ];
        
        Quiz::update($quizId, $updateData);
        
        // Delete existing questions and re-add
        Question::deleteByQuiz($quizId);
        if (isset($_POST['questions']) && is_array($_POST['questions'])) {
            $orderNum = 0;
            foreach ($_POST['questions'] as $qIndex => $q) {
                if (empty($q['question_text'])) continue;
                
                $questionType = sanitize($q['question_type'] ?? 'multiple_choice');
                $questionData = null;
                $correctAnswer = '';
                
                // Handle drag-and-drop questions specially
                        if ($questionType === 'drag_and_drop') {
                            $ddAnswers = isset($q['dd_answers']) && is_array($q['dd_answers']) ? $q['dd_answers'] : [];
                            $ddExistingImages = isset($q['dd_existing_images']) && is_array($q['dd_existing_images']) ? $q['dd_existing_images'] : [];
                            
                            $pairs = [];
                            foreach ($ddAnswers as $pairIndex => $answer) {
                                $imagePath = $ddExistingImages[$pairIndex] ?? null;
                                if (isset($_FILES['questions']['tmp_name'][$qIndex]['dd_images'][$pairIndex]) && 
                                    isset($_FILES['questions']['error'][$qIndex]['dd_images'][$pairIndex]) &&
                                    $_FILES['questions']['error'][$qIndex]['dd_images'][$pairIndex] === UPLOAD_ERR_OK) {
                                    
                                    $file = [
                                        'tmp_name' => $_FILES['questions']['tmp_name'][$qIndex]['dd_images'][$pairIndex],
                                        'name' => $_FILES['questions']['name'][$qIndex]['dd_images'][$pairIndex],
                                        'error' => $_FILES['questions']['error'][$qIndex]['dd_images'][$pairIndex]
                                    ];
                                    $newImagePath = self::uploadImage($file);
                                    if ($newImagePath) {
                                        $imagePath = $newImagePath;
                                    }
                                }
                                
                                if (!empty($answer) || !empty($imagePath)) {
                                    $pairs[] = [
                                        'image' => $imagePath,
                                        'answer' => sanitize($answer)
                                    ];
                                }
                            }
                            
                            $questionData = json_encode($pairs);
                        } else if ($questionType === 'categorize') {
                            $categories = isset($q['cat_categories']) ? array_values(array_filter(array_map('trim', explode(',', $q['cat_categories'])))) : [];
                            $itemTexts = isset($q['cat_items']) && is_array($q['cat_items']) ? $q['cat_items'] : [];
                            $itemCats = isset($q['cat_item_category']) && is_array($q['cat_item_category']) ? $q['cat_item_category'] : [];
                            $items = [];
                            foreach ($itemTexts as $i => $text) {
                                if (empty(trim($text))) continue;
                                $catName = trim($itemCats[$i] ?? '');
                                $catIndex = array_search($catName, $categories);
                                $items[] = [
                                    'text' => sanitize($text),
                                    'category' => $catIndex !== false ? (int)$catIndex : null
                                ];
                            }
                            $questionData = json_encode(['categories' => array_map('sanitize', $categories), 'items' => $items]);
                        } else if ($questionType === 'match') {
                            $left = isset($q['match_left']) && is_array($q['match_left']) ? $q['match_left'] : [];
                            $right = isset($q['match_right']) && is_array($q['match_right']) ? $q['match_right'] : [];
                            $leftClean = [];
                            $rightClean = [];
                            foreach ($left as $i => $l) {
                                if (empty(trim($l)) && empty(trim($right[$i] ?? ''))) continue;
                                $leftClean[] = sanitize($l);
                                $rightClean[] = sanitize($right[$i] ?? '');
                            }
                            $questionData = json_encode(['left' => $leftClean, 'right' => $rightClean]);
                        } else {
                    // Handle other question types
                    $questionData = isset($q['question_data']) ? json_encode($q['question_data']) : null;
                    
                    if ($questionType === 'multi_select') {
                        $correctAnswers = isset($q['correct_answer']) && is_array($q['correct_answer']) 
                            ? array_map('sanitize', $q['correct_answer']) 
                            : [];
                        $correctAnswer = implode(',', $correctAnswers);
                    } else {
                        $correctAnswer = sanitize($q['correct_answer'] ?? '');
                    }
                }
                
                if ($questionType === 'true_false') {
                    $q['option_a'] = 'Benar';
                    $q['option_b'] = 'Salah';
                    $q['option_c'] = '';
                    $q['option_d'] = '';
                }
                
                $allowPartial = isset($q['allow_partial_score']) ? 1 : 0;
                
                // Process question image upload
                $questionImagePath = $q['question_image_existing'] ?? null;
                if (isset($_FILES['questions']['tmp_name'][$qIndex]['question_image']) && 
                    isset($_FILES['questions']['error'][$qIndex]['question_image']) &&
                    $_FILES['questions']['error'][$qIndex]['question_image'] === UPLOAD_ERR_OK) {
                    $file = [
                        'tmp_name' => $_FILES['questions']['tmp_name'][$qIndex]['question_image'],
                        'name' => $_FILES['questions']['name'][$qIndex]['question_image'],
                        'error' => $_FILES['questions']['error'][$qIndex]['question_image']
                    ];
                    $newImagePath = self::uploadImage($file);
                    if ($newImagePath) {
                        $questionImagePath = $newImagePath;
                    }
                }
                
                // Process option images upload
                $optionImages = [
                    'a' => $q['option_a_image_existing'] ?? null,
                    'b' => $q['option_b_image_existing'] ?? null,
                    'c' => $q['option_c_image_existing'] ?? null,
                    'd' => $q['option_d_image_existing'] ?? null
                ];
                
                foreach ($optionImages as $opt => $existingPath) {
                    if (isset($_FILES['questions']['tmp_name'][$qIndex]["option_{$opt}_image"]) && 
                        isset($_FILES['questions']['error'][$qIndex]["option_{$opt}_image"]) &&
                        $_FILES['questions']['error'][$qIndex]["option_{$opt}_image"] === UPLOAD_ERR_OK) {
                        $file = [
                            'tmp_name' => $_FILES['questions']['tmp_name'][$qIndex]["option_{$opt}_image"],
                            'name' => $_FILES['questions']['name'][$qIndex]["option_{$opt}_image"],
                            'error' => $_FILES['questions']['error'][$qIndex]["option_{$opt}_image"]
                        ];
                        $newImagePath = self::uploadImage($file);
                        if ($newImagePath) {
                            $optionImages[$opt] = $newImagePath;
                        }
                    }
                }
                
                Question::create([
                    'quiz_id' => $quizId,
                    'question_text' => sanitize($q['question_text']),
                    'question_image' => $questionImagePath,
                    'question_type' => $questionType,
                    'question_data' => $questionData,
                    'option_a' => sanitize($q['option_a'] ?? ''),
                    'option_a_image' => $optionImages['a'],
                    'option_b' => sanitize($q['option_b'] ?? ''),
                    'option_b_image' => $optionImages['b'],
                    'option_c' => sanitize($q['option_c'] ?? ''),
                    'option_c_image' => $optionImages['c'],
                    'option_d' => sanitize($q['option_d'] ?? ''),
                    'option_d_image' => $optionImages['d'],
                    'correct_answer' => $correctAnswer,
                    'allow_partial_score' => $allowPartial,
                    'explanation' => sanitize($q['explanation'] ?? ''),
                    'points' => !empty($q['points']) ? intval($q['points']) : 10,
                    'order_num' => $orderNum++
                ]);
            }
        }
        
        setFlash('success', 'Kuis berhasil diperbarui.');
        redirect('/public/quiz/manage.php');
    }
    
    /**
     * Submit quiz answers (Student)
     */
    public static function submit($quizId) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $user = currentUser();
        if ($user['role'] !== 'student') {
            setFlash('danger', 'Hanya siswa yang dapat mengerjakan kuis.');
            redirectBack();
        }
        
        $quiz = Quiz::find($quizId);
        if (!$quiz || !$quiz['is_published']) {
            setFlash('danger', 'Kuis tidak tersedia.');
            redirect('/public/quiz/history.php');
        }
        
        // Check if already passed
        if (Quiz::hasPassed($quizId, $user['id'])) {
            setFlash('success', 'Selamat! Anda telah lulus kuis ini dan tidak perlu mengerjakannya lagi.');
            redirect('/public/quiz/history.php');
        }
        
        // Check max attempts again for safety
        $attemptCount = Quiz::getAttemptCount($quizId, $user['id']);
        $maxAttempts = $quiz['max_attempts'] ?? 3;
        if ($maxAttempts > 0 && $attemptCount >= $maxAttempts) {
            setFlash('danger', "Anda telah mencapai batas maksimal percobaan kuis ini ($maxAttempts kali).");
            redirect('/public/quiz/history.php');
        }
        
        $answers = $_POST['answers'] ?? []; // format: ['question_id' => 'answer_letter' or array or JSON]
        $questions = Question::byQuiz($quizId);
        
        $totalQuestions = count($questions);
        if ($totalQuestions === 0) {
            setFlash('warning', 'Kuis ini belum memiliki soal.');
            redirectBack();
        }
        
        $totalPoints = Question::getTotalPoints($quizId);
        $earnedPoints = 0;
        $correctCount = 0;
        $answerData = [];
        
        foreach ($questions as $q) {
            $questionType = $q['question_type'] ?? 'multiple_choice';
            $userAns = $answers[$q['id']] ?? null;
            $isCorrect = false;
            $earnedForQuestion = 0;
            $userAnsStr = '';
            
            // Process answers based on question type
            if ($questionType === 'drag_and_drop') {
                // Handle drag and drop
                $pairs = json_decode($q['question_data'], true);
                if (!is_array($pairs)) {
                    $pairs = [];
                }
                
                // Get user answers
                if (is_string($userAns) && !empty($userAns)) {
                    $userPairs = json_decode($userAns, true);
                    if (!is_array($userPairs)) $userPairs = [];
                } else if (is_array($userAns)) {
                    $userPairs = $userAns;
                } else {
                    $userPairs = [];
                }
                
                // Grade: Check if each pair's image and answer match the original pair index
                $correctPairs = 0;
                $totalPairs = count($pairs);
                
                foreach ($userPairs as $userPair) {
                    if (isset($userPair['image-idx']) && isset($userPair['answer-idx'])) {
                        // Check if image and answer are from the same original pair
                        if ((string)$userPair['image-idx'] === (string)$userPair['answer-idx']) {
                            $correctPairs++;
                        }
                    }
                }
                
                // All pairs must be correctly matched
                $isCorrect = ($correctPairs === $totalPairs) && ($totalPairs > 0);
                $earnedForQuestion = $isCorrect ? $q['points'] : 0;
                $userAnsStr = is_array($userPairs) ? json_encode($userPairs) : '';
            } else if ($questionType === 'categorize') {
                $data = json_decode($q['question_data'], true);
                $items = is_array($data) && isset($data['items']) ? $data['items'] : [];
                $totalItems = count($items);

                $userCats = [];
                if (is_string($userAns) && !empty($userAns)) {
                    $userCats = json_decode($userAns, true);
                }
                if (!is_array($userCats)) {
                    $userCats = is_array($userAns) ? $userAns : [];
                }

                $correctItems = 0;
                foreach ($items as $i => $item) {
                    $expected = isset($item['category']) ? (string)$item['category'] : null;
                    $given = isset($userCats[$i]) ? (string)$userCats[$i] : null;
                    if ($expected !== null && $given !== null && $expected === $given) {
                        $correctItems++;
                    }
                }

                if ($totalItems > 0 && $q['allow_partial_score']) {
                    $fraction = $correctItems / $totalItems;
                    $earnedForQuestion = $fraction * $q['points'];
                    $isCorrect = ($correctItems === $totalItems);
                } else {
                    $isCorrect = ($totalItems > 0) && ($correctItems === $totalItems);
                    $earnedForQuestion = $isCorrect ? $q['points'] : 0;
                }
                $userAnsStr = is_array($userCats) ? json_encode($userCats) : '';
            } else if ($questionType === 'match') {
                $data = json_decode($q['question_data'], true);
                $left = is_array($data) && isset($data['left']) ? $data['left'] : [];
                $totalPairsM = count($left);

                $userMatches = [];
                if (is_string($userAns) && !empty($userAns)) {
                    $userMatches = json_decode($userAns, true);
                }
                if (!is_array($userMatches)) {
                    $userMatches = is_array($userAns) ? $userAns : [];
                }

                $correctMatches = 0;
                foreach ($left as $i => $val) {
                    $given = isset($userMatches[$i]) ? (string)$userMatches[$i] : null;
                    if ($given !== null && $given === (string)$i) {
                        $correctMatches++;
                    }
                }

                if ($totalPairsM > 0 && $q['allow_partial_score']) {
                    $fraction = $correctMatches / $totalPairsM;
                    $earnedForQuestion = $fraction * $q['points'];
                    $isCorrect = ($correctMatches === $totalPairsM);
                } else {
                    $isCorrect = ($totalPairsM > 0) && ($correctMatches === $totalPairsM);
                    $earnedForQuestion = $isCorrect ? $q['points'] : 0;
                }
                $userAnsStr = is_array($userMatches) ? json_encode($userMatches) : '';
            } else if ($questionType === 'multi_select') {
                // Get correct answers as array
                $correctAnswers = explode(',', $q['correct_answer']);
                $correctAnswers = array_map('strtoupper', array_filter($correctAnswers));
                
                // Get user answers as array
                $userAnswers = is_array($userAns) 
                    ? array_map('strtoupper', array_map('sanitize', $userAns)) 
                    : [];
                
                // Calculate correctness
                $allCorrectSelected = count(array_intersect($userAnswers, $correctAnswers)) === count($correctAnswers);
                $noIncorrectSelected = count(array_diff($userAnswers, $correctAnswers)) === 0;
                
                if ($q['allow_partial_score']) {
                    $totalCorrect = count($correctAnswers);
                    $selectedCorrect = count(array_intersect($userAnswers, $correctAnswers));
                    $selectedIncorrect = count(array_diff($userAnswers, $correctAnswers));
                    
                    if ($totalCorrect > 0) {
                        $fraction = max(0, ($selectedCorrect - $selectedIncorrect) / $totalCorrect);
                        $earnedForQuestion = $fraction * $q['points'];
                        if ($fraction === 1) {
                            $isCorrect = true;
                        }
                    }
                } else {
                    $isCorrect = $allCorrectSelected && $noIncorrectSelected;
                    if ($isCorrect) {
                        $earnedForQuestion = $q['points'];
                    }
                }
                
                $userAnsStr = implode(',', $userAnswers);
            } else {
                // Single answer (multiple choice or true/false)
                $userAnsStr = is_array($userAns) ? implode(',', $userAns) : strtoupper(sanitize($userAns ?? ''));
                $isCorrect = ($userAnsStr === $q['correct_answer']);
                if ($isCorrect) {
                    $earnedForQuestion = $q['points'];
                }
            }
            
            if ($isCorrect) {
                $correctCount++;
            }
            $earnedPoints += $earnedForQuestion;
            
            $answerData[] = [
                'question_id' => $q['id'],
                'user_answer' => $userAnsStr,
                'is_correct' => $isCorrect,
                'points' => $q['points'],
                'earned_points' => $earnedForQuestion
            ];
        }
        
        $score = ($totalPoints > 0) ? ($earnedPoints / $totalPoints) * 100 : 0;
        $wrongCount = $totalQuestions - $correctCount;
        
        // Save result
        $resultId = QuizResult::create([
            'user_id' => $user['id'],
            'quiz_id' => $quizId,
            'score' => $score,
            'total_questions' => $totalQuestions,
            'correct_answers' => $correctCount,
            'wrong_answers' => $wrongCount,
            'answers_data' => $answerData
        ]);
        
        // Log history
        LearningHistory::log($user['id'], 'take_quiz', $quiz['module_id'], null, "/public/quiz/result.php?id=$resultId", 0);
        
        // Streak check
        AuthController::updateStreak($user['id']);
        
        setFlash('success', 'Kuis berhasil diselesaikan!');
        redirect('/public/quiz/result.php?id=' . $resultId);
    }
}
