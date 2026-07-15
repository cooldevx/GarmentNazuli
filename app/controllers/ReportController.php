<?php
/**
 * ReportController
 * Handles aggregation of data for reporting
 */
require_once dirname(__DIR__) . '/config/app.php';
require_once APP_PATH . '/models/LearningHistory.php';
require_once APP_PATH . '/models/QuizResult.php';
require_once APP_PATH . '/models/User.php';

class ReportController {

    /**
     * Get learning statistics for a specific student
     */
    public static function getStudentStats($userId) {
        $totalTime = LearningHistory::getTotalStudyTime($userId);
        $totalQuizzes = QuizResult::getTotalQuizzesTaken($userId);
        $avgScore = QuizResult::getAverageScore($userId);
        $streak = User::getStreak($userId);
        
        // Get activity by day for chart
        $query = "SELECT DATE(accessed_at) as date, SUM(duration) as seconds
                  FROM learning_history
                  WHERE user_id = :user_id AND accessed_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                  GROUP BY DATE(accessed_at)
                  ORDER BY date ASC";
        $chartData = Database::query($query, ['user_id' => $userId])->fetchAll(PDO::FETCH_ASSOC);

        // Get Quiz Score Progress Chart Data
        $queryQuiz = "SELECT DATE(completed_at) as date, AVG(score) as avg_score
                      FROM quiz_results
                      WHERE user_id = :user_id
                      GROUP BY DATE(completed_at)
                      ORDER BY date ASC";
        $quizProgress = Database::query($queryQuiz, ['user_id' => $userId])->fetchAll(PDO::FETCH_ASSOC);

        // Calculate Module Completion Progress
        $totalModules = Database::query("SELECT COUNT(*) FROM modules")->fetchColumn();
        $viewedModules = Database::query(
            "SELECT COUNT(DISTINCT module_id) FROM learning_history WHERE user_id = :user_id AND action_type = 'view_module' AND module_id IS NOT NULL", 
            ['user_id' => $userId]
        )->fetchColumn();
        $moduleProgress = $totalModules > 0 ? round(($viewedModules / $totalModules) * 100) : 0;

        // Calculate Anonymous Rank
        $allScores = Database::query(
            "SELECT user_id, AVG(score) as avg_score 
             FROM quiz_results 
             GROUP BY user_id 
             ORDER BY avg_score DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
        
        $rank = 0;
        $totalRanked = count($allScores);
        foreach ($allScores as $index => $row) {
            if ($row['user_id'] == $userId) {
                $rank = $index + 1;
                break;
            }
        }
        $totalStudents = Database::query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
        if ($totalRanked == 0) $totalRanked = $totalStudents;

        return [
            'total_time' => $totalTime,
            'total_quizzes' => $totalQuizzes,
            'avg_score' => $avgScore,
            'streak' => $streak['streak_count'] ?? 0,
            'chart_data' => $chartData,
            'quiz_progress' => $quizProgress,
            'module_progress' => $moduleProgress,
            'rank' => $rank,
            'total_students' => $totalStudents,
            'total_ranked' => $totalRanked
        ];
    }
    
    /**
     * Get class/teacher statistics
     */
    public static function getTeacherStats($teacherId) {
        // Total students active
        $query = "SELECT COUNT(DISTINCT h.user_id) as total_students
                  FROM learning_history h
                  WHERE h.user_id IN (SELECT id FROM users WHERE role = 'student')";
        $students = Database::query($query)->fetchColumn();
        
        // Average quiz score for all students
        $query2 = "SELECT AVG(qr.score) as avg_score FROM quiz_results qr";
        $avgScore = Database::query($query2)->fetchColumn();
        
        // Top modules
        $query3 = "SELECT title, view_count FROM modules WHERE teacher_id = :teacher_id ORDER BY view_count DESC LIMIT 5";
        $topModules = Database::query($query3, ['teacher_id' => $teacherId])->fetchAll(PDO::FETCH_ASSOC);
        
        // Get comprehensive student recap
        $recapQuery = "
            SELECT 
                u.id as user_id, 
                u.name, 
                u.email,
                u.streak_count,
                (SELECT COUNT(DISTINCT module_id) FROM learning_history WHERE user_id = u.id AND action_type = 'view_module') as modules_read,
                (SELECT COUNT(*) FROM quiz_results WHERE user_id = u.id) as quizzes_taken,
                (SELECT AVG(score) FROM quiz_results WHERE user_id = u.id) as average_score,
                (SELECT MAX(accessed_at) FROM learning_history WHERE user_id = u.id) as last_active
            FROM users u
            WHERE u.role = 'student'
            ORDER BY average_score DESC
        ";
        $studentRecap = Database::query($recapQuery)->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate average module completion
        $totalModules = Database::query("SELECT COUNT(*) FROM modules")->fetchColumn();
        $classModuleProgress = 0;
        if ($totalModules > 0 && count($studentRecap) > 0) {
            $totalRead = array_sum(array_column($studentRecap, 'modules_read'));
            $classModuleProgress = round(($totalRead / (count($studentRecap) * $totalModules)) * 100);
        }
        
        return [
            'active_students' => $students,
            'avg_class_score' => $avgScore ? round($avgScore, 1) : 0,
            'top_modules' => $topModules,
            'student_recap' => $studentRecap,
            'class_module_progress' => $classModuleProgress,
            'total_modules' => $totalModules
        ];
    }
}
