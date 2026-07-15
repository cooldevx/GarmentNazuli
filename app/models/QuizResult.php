<?php
/**
 * Quiz Result Model
 */

class QuizResult {
    
    public static function find($id) {
        return Database::fetch(
            "SELECT qr.*, q.title as quiz_title, u.name as student_name 
             FROM quiz_results qr 
             LEFT JOIN quizzes q ON qr.quiz_id = q.id 
             LEFT JOIN users u ON qr.user_id = u.id 
             WHERE qr.id = ?", [$id]
        );
    }
    
    public static function byUser($userId, $limit = null) {
        $sql = "SELECT qr.*, q.title as quiz_title, q.passing_score, m.title as module_title
                FROM quiz_results qr 
                LEFT JOIN quizzes q ON qr.quiz_id = q.id 
                LEFT JOIN modules m ON q.module_id = m.id 
                WHERE qr.user_id = ? ORDER BY qr.completed_at DESC";
        if ($limit) $sql .= " LIMIT " . intval($limit);
        return Database::fetchAll($sql, [$userId]);
    }
    
    public static function byQuiz($quizId) {
        return Database::fetchAll(
            "SELECT qr.*, u.name as student_name 
             FROM quiz_results qr 
             LEFT JOIN users u ON qr.user_id = u.id 
             WHERE qr.quiz_id = ? ORDER BY qr.score DESC",
            [$quizId]
        );
    }
    
    public static function create($data) {
        return Database::insert(
            "INSERT INTO quiz_results (quiz_id, user_id, score, total_questions, correct_answers, wrong_answers, answers_data, time_spent, attempt_number, started_at, completed_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            [
                $data['quiz_id'], $data['user_id'], $data['score'],
                $data['total_questions'], $data['correct_answers'], $data['wrong_answers'],
                json_encode($data['answers_data'] ?? []), $data['time_spent'] ?? 0,
                $data['attempt_number'] ?? 1, $data['started_at'] ?? date('Y-m-d H:i:s')
            ]
        );
    }
    
    public static function getAverageScore($userId) {
        $result = Database::fetch(
            "SELECT AVG(score) as avg_score FROM quiz_results WHERE user_id = ?",
            [$userId]
        );
        return $result ? round($result['avg_score'], 1) : 0;
    }
    
    public static function getTotalQuizzesTaken($userId) {
        $result = Database::fetch(
            "SELECT COUNT(DISTINCT quiz_id) as total FROM quiz_results WHERE user_id = ?",
            [$userId]
        );
        return $result['total'];
    }
    
    public static function getPassRate($userId) {
        $result = Database::fetch(
            "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN qr.score >= q.passing_score THEN 1 ELSE 0 END) as passed
             FROM quiz_results qr
             LEFT JOIN quizzes q ON qr.quiz_id = q.id
             WHERE qr.user_id = ?",
            [$userId]
        );
        if ($result['total'] == 0) return 0;
        return round(($result['passed'] / $result['total']) * 100, 1);
    }
    
    public static function getRecentResults($limit = 10) {
        return Database::fetchAll(
            "SELECT qr.*, q.title as quiz_title, u.name as student_name 
             FROM quiz_results qr 
             LEFT JOIN quizzes q ON qr.quiz_id = q.id 
             LEFT JOIN users u ON qr.user_id = u.id 
             ORDER BY qr.completed_at DESC LIMIT " . intval($limit)
        );
    }
    
    public static function getWithDetails($id) {
        return Database::fetch(
            "SELECT qr.*, q.title as quiz_title, q.module_id, u.name as student_name 
             FROM quiz_results qr 
             LEFT JOIN quizzes q ON qr.quiz_id = q.id 
             LEFT JOIN users u ON qr.user_id = u.id 
             WHERE qr.id = ?", [$id]
        );
    }
    
    public static function getHistoryByUser($userId) {
        $sql = "SELECT qr.*, q.title as quiz_title, q.passing_score, m.title as module_title
                FROM quiz_results qr 
                LEFT JOIN quizzes q ON qr.quiz_id = q.id 
                LEFT JOIN modules m ON q.module_id = m.id 
                WHERE qr.user_id = ? ORDER BY qr.completed_at DESC";
        return Database::fetchAll($sql, [$userId]);
    }
    
    public static function getLatestByUser($userId, $quizId) {
        return Database::fetch(
            "SELECT * FROM quiz_results WHERE user_id = ? AND quiz_id = ? ORDER BY completed_at DESC LIMIT 1",
            [$userId, $quizId]
        );
    }
}
