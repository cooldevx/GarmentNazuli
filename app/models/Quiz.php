<?php
/**
 * Quiz Model
 */

class Quiz {
    
    public static function find($id) {
        return Database::fetch(
            "SELECT q.*, m.title as module_title, u.name as teacher_name,
                    (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count
             FROM quizzes q 
             LEFT JOIN modules m ON q.module_id = m.id 
             LEFT JOIN users u ON q.teacher_id = u.id 
             WHERE q.id = ?", [$id]
        );
    }
    
    public static function all($active = true, $limit = null) {
        $sql = "SELECT q.*, m.title as module_title, u.name as teacher_name,
                       (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count
                FROM quizzes q 
                LEFT JOIN modules m ON q.module_id = m.id 
                LEFT JOIN users u ON q.teacher_id = u.id";
        $params = [];
        
        if ($active) {
            $sql .= " WHERE q.is_active = 1";
        }
        
        $sql .= " ORDER BY q.created_at DESC";
        if ($limit) $sql .= " LIMIT " . intval($limit);
        
        return Database::fetchAll($sql, $params);
    }
    
    public static function byTeacher($teacherId) {
        return Database::fetchAll(
            "SELECT q.*, m.title as module_title,
                    (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count
             FROM quizzes q 
             LEFT JOIN modules m ON q.module_id = m.id 
             WHERE q.teacher_id = ? ORDER BY q.created_at DESC",
            [$teacherId]
        );
    }
    
    public static function byModule($moduleId) {
        return Database::fetchAll(
            "SELECT q.*, (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count
             FROM quizzes q WHERE q.module_id = ? AND q.is_active = 1 ORDER BY q.created_at DESC",
            [$moduleId]
        );
    }
    
    public static function count() {
        $result = Database::fetch("SELECT COUNT(*) as total FROM quizzes");
        return $result['total'];
    }
    
    public static function create($data) {
        return Database::insert(
            "INSERT INTO quizzes (module_id, title, description, teacher_id, time_limit, passing_score, max_attempts, shuffle_questions, is_active, is_published, game_reading_time, game_answer_time) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['module_id'] ?? null, $data['title'], $data['description'] ?? '',
                $data['teacher_id'], $data['time_limit'] ?? 30,
                $data['passing_score'] ?? 70, $data['max_attempts'] ?? 3,
                $data['shuffle_questions'] ?? 0, $data['is_active'] ?? 1,
                $data['is_published'] ?? 0, 
                $data['game_reading_time'] ?? 5, $data['game_answer_time'] ?? 10
            ]
        );
    }
    
    public static function update($id, $data) {
        $fields = [];
        $params = [];
        foreach ($data as $key => $value) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
        $params[] = $id;
        return Database::update("UPDATE quizzes SET " . implode(', ', $fields) . " WHERE id = ?", $params);
    }
    
    public static function delete($id) {
        return Database::delete("DELETE FROM quizzes WHERE id = ?", [$id]);
    }
    
    public static function getAttemptCount($quizId, $userId) {
        $result = Database::fetch(
            "SELECT COUNT(*) as attempts FROM quiz_results WHERE quiz_id = ? AND user_id = ?",
            [$quizId, $userId]
        );
        return $result['attempts'];
    }
    
    public static function hasAttempted($quizId, $userId) {
        $result = Database::fetch(
            "SELECT id FROM quiz_results WHERE quiz_id = ? AND user_id = ? LIMIT 1",
            [$quizId, $userId]
        );
        return $result !== false;
    }
    
    public static function getBestScore($quizId, $userId) {
        $result = Database::fetch(
            "SELECT MAX(score) as best_score FROM quiz_results WHERE quiz_id = ? AND user_id = ?",
            [$quizId, $userId]
        );
        return $result ? $result['best_score'] : 0;
    }
    
    public static function hasPassed($quizId, $userId) {
        $result = Database::fetch(
            "SELECT qr.* FROM quiz_results qr 
             LEFT JOIN quizzes q ON qr.quiz_id = q.id 
             WHERE qr.quiz_id = ? AND qr.user_id = ? 
             AND qr.score >= q.passing_score 
             LIMIT 1",
            [$quizId, $userId]
        );
        return $result !== false;
    }
    
    public static function getAvailableForStudent($userId, $moduleId = null) {
        $sql = "SELECT q.*, m.title as module_title,
                       (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count
                FROM quizzes q 
                LEFT JOIN modules m ON q.module_id = m.id 
                WHERE q.is_published = 1 AND q.is_active = 1";
        $params = [];
        
        if ($moduleId) {
            $sql .= " AND q.module_id = ?";
            $params[] = $moduleId;
        }
        
        $sql .= " ORDER BY q.created_at DESC";
        return Database::fetchAll($sql, $params);
    }
}
