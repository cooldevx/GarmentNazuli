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
        $query = "SELECT DATE(accessed_at) as date, SUM(time_spent) as seconds
                  FROM learning_history
                  WHERE user_id = :user_id AND accessed_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                  GROUP BY DATE(accessed_at)
                  ORDER BY date ASC";
        $chartData = Database::query($query, ['user_id' => $userId])->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'total_time' => $totalTime,
            'total_quizzes' => $totalQuizzes,
            'avg_score' => $avgScore,
            'streak' => $streak['streak_count'] ?? 0,
            'chart_data' => $chartData
        ];
    }
    
    /**
     * Get class/teacher statistics
     */
    public static function getTeacherStats($teacherId) {
        // Total students who interacted with teacher's content
        $query = "SELECT COUNT(DISTINCT h.user_id) as total_students
                  FROM learning_history h
                  JOIN modules m ON h.module_id = m.id
                  WHERE m.teacher_id = :teacher_id";
        $students = Database::query($query, ['teacher_id' => $teacherId])->fetchColumn();
        
        // Average quiz score for teacher's quizzes
        $query2 = "SELECT AVG(qr.score) as avg_score
                   FROM quiz_results qr
                   JOIN quizzes q ON qr.quiz_id = q.id
                   WHERE q.teacher_id = :teacher_id";
        $avgScore = Database::query($query2, ['teacher_id' => $teacherId])->fetchColumn();
        
        // Top modules
        $query3 = "SELECT title, view_count FROM modules WHERE teacher_id = :teacher_id ORDER BY view_count DESC LIMIT 5";
        $topModules = Database::query($query3, ['teacher_id' => $teacherId])->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'active_students' => $students,
            'avg_class_score' => $avgScore ? round($avgScore, 1) : 0,
            'top_modules' => $topModules
        ];
    }
}
