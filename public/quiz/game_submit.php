<?php
/**
 * Game Submit — AJAX endpoint for mini game score submission
 * Accepts JSON POST, returns JSON response
 */
header('Content-Type: application/json');
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/StudentMiddleware.php';
require_once APP_PATH . '/models/Quiz.php';
require_once APP_PATH . '/models/Question.php';
require_once APP_PATH . '/models/QuizResult.php';
require_once APP_PATH . '/models/LearningHistory.php';
require_once APP_PATH . '/controllers/AuthController.php';

// Must be POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Must be logged in as student
if (!isLoggedIn()) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$user = currentUser();
if ($user['role'] !== 'student') {
    echo json_encode(['error' => 'Only students can submit game results']);
    exit;
}

// Parse JSON body
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
    echo json_encode(['error' => 'Invalid JSON body']);
    exit;
}

// Verify CSRF
$csrf = $data['csrf_token'] ?? '';
if (!verifyCsrf($csrf)) {
    echo json_encode(['error' => 'Invalid CSRF token']);
    exit;
}

$quizId  = intval($data['quiz_id'] ?? 0);
$quiz    = Quiz::find($quizId);

if (!$quiz || !$quiz['is_published']) {
    echo json_encode(['error' => 'Quiz not found or not published']);
    exit;
}

// Check if already passed
if (Quiz::hasPassed($quizId, $user['id'])) {
    // Return success silently (they might submit twice due to network)
    $latest = QuizResult::getLatestByUser($user['id'], $quizId);
    echo json_encode(['result_id' => $latest ? $latest['id'] : null, 'already_passed' => true]);
    exit;
}

// Check max attempts
$attemptCount = Quiz::getAttemptCount($quizId, $user['id']);
$maxAttempts  = $quiz['max_attempts'] ?? 3;
if ($maxAttempts > 0 && $attemptCount >= $maxAttempts) {
    echo json_encode(['error' => 'Max attempts reached']);
    exit;
}

// Process answers from game
$rawAnswers     = $data['answers'] ?? [];
$totalQuestions = intval($data['total'] ?? count($rawAnswers));
$totalPoints    = Question::getTotalPoints($quizId);
$earnedPoints   = 0;
$correctCount   = 0;
$answerData     = [];

foreach ($rawAnswers as $a) {
    $qId       = intval($a['question_id'] ?? 0);
    $userAns   = strtoupper(sanitize($a['user_answer'] ?? ''));
    $isCorrect = (bool)($a['is_correct'] ?? false);
    $pts       = intval($a['points'] ?? 10);
    $earned    = intval($a['earned_points'] ?? 0);

    if ($isCorrect) {
        $correctCount++;
        $earnedPoints += $pts;
    }

    $answerData[] = [
        'question_id'   => $qId,
        'user_answer'   => $userAns,
        'is_correct'    => $isCorrect,
        'points'        => $pts,
        'earned_points' => $earned,
    ];
}

// Calculate score as percentage
$score      = ($totalPoints > 0) ? ($earnedPoints / $totalPoints) * 100 : 0;
$wrongCount = max(0, $totalQuestions - $correctCount);

// Save result
$resultId = QuizResult::create([
    'user_id'          => $user['id'],
    'quiz_id'          => $quizId,
    'score'            => $score,
    'total_questions'  => $totalQuestions,
    'correct_answers'  => $correctCount,
    'wrong_answers'    => $wrongCount,
    'answers_data'     => $answerData,
]);

if ($resultId) {
    // Log learning history
    LearningHistory::log($user['id'], 'take_quiz', $quiz['module_id'], null, "/public/quiz/result.php?id=$resultId&game=1", 0);
    // Update streak
    AuthController::updateStreak($user['id']);

    echo json_encode([
        'success'   => true,
        'result_id' => $resultId,
        'score'     => round($score),
        'correct'   => $correctCount,
        'wrong'     => $wrongCount,
    ]);
} else {
    echo json_encode(['error' => 'Failed to save result']);
}
