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
     * Create new quiz (Teacher/Admin)
     */
    public static function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $title = sanitize($_POST['title'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $module_id = !empty($_POST['module_id']) ? intval($_POST['module_id']) : null;
        $time_limit = !empty($_POST['time_limit']) ? intval($_POST['time_limit']) : null;
        $max_attempts = !empty($_POST['max_attempts']) ? intval($_POST['max_attempts']) : 3;
        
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
            'is_published' => isset($_POST['is_published']) ? 1 : 0
        ]);
        
        if ($quizId) {
            // Process questions if provided
            if (isset($_POST['questions']) && is_array($_POST['questions'])) {
                foreach ($_POST['questions'] as $q) {
                    if (empty($q['question_text'])) continue;
                    
                    Question::create([
                        'quiz_id' => $quizId,
                        'question_text' => sanitize($q['question_text']),
                        'option_a' => sanitize($q['option_a']),
                        'option_b' => sanitize($q['option_b']),
                        'option_c' => sanitize($q['option_c']),
                        'option_d' => sanitize($q['option_d']),
                        'correct_answer' => sanitize($q['correct_answer']),
                        'explanation' => sanitize($q['explanation'] ?? '')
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
        
        if (!$quiz || ($user['role'] !== 'admin' && $quiz['teacher_id'] != $user['id'])) {
            setFlash('danger', 'Anda tidak memiliki izin untuk mengedit kuis ini.');
            redirectBack();
        }
        
        $updateData = [
            'module_id' => $module_id,
            'title' => $title,
            'description' => $description,
            'time_limit' => $time_limit,
            'max_attempts' => $max_attempts,
            'is_published' => isset($_POST['is_published']) ? 1 : 0
        ];
        
        Quiz::update($quizId, $updateData);
        
        // Delete existing questions and re-add
        Question::deleteByQuiz($quizId);
        if (isset($_POST['questions']) && is_array($_POST['questions'])) {
            foreach ($_POST['questions'] as $q) {
                if (empty($q['question_text'])) continue;
                
                Question::create([
                    'quiz_id' => $quizId,
                    'question_text' => sanitize($q['question_text']),
                    'option_a' => sanitize($q['option_a']),
                    'option_b' => sanitize($q['option_b']),
                    'option_c' => sanitize($q['option_c']),
                    'option_d' => sanitize($q['option_d']),
                    'correct_answer' => sanitize($q['correct_answer']),
                    'explanation' => sanitize($q['explanation'] ?? '')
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
        
        $answers = $_POST['answers'] ?? []; // format: ['question_id' => 'answer_letter']
        $questions = Question::byQuiz($quizId);
        
        $totalQuestions = count($questions);
        if ($totalQuestions === 0) {
            setFlash('warning', 'Kuis ini belum memiliki soal.');
            redirectBack();
        }
        
        $correctCount = 0;
        $answerData = [];
        
        foreach ($questions as $q) {
            $userAns = isset($answers[$q['id']]) ? strtoupper(sanitize($answers[$q['id']])) : null;
            $isCorrect = ($userAns === $q['correct_answer']);
            
            if ($isCorrect) $correctCount++;
            
            $answerData[] = [
                'question_id' => $q['id'],
                'user_answer' => $userAns,
                'is_correct' => $isCorrect
            ];
        }
        
        $score = ($correctCount / $totalQuestions) * 100;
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
