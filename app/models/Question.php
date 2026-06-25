<?php
/**
 * Question Model
 */

class Question {
    
    public static function find($id) {
        return Database::fetch("SELECT * FROM questions WHERE id = ?", [$id]);
    }
    
    public static function byQuiz($quizId, $shuffle = false) {
        $sql = "SELECT * FROM questions WHERE quiz_id = ?";
        $sql .= $shuffle ? " ORDER BY RAND()" : " ORDER BY order_num ASC";
        return Database::fetchAll($sql, [$quizId]);
    }
    
    public static function count($quizId) {
        $result = Database::fetch("SELECT COUNT(*) as total FROM questions WHERE quiz_id = ?", [$quizId]);
        return $result['total'];
    }
    
    public static function create($data) {
        return Database::insert(
            "INSERT INTO questions (quiz_id, question_text, question_image, option_a, option_b, option_c, option_d, correct_answer, explanation, points, order_num) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['quiz_id'], $data['question_text'], $data['question_image'] ?? null,
                $data['option_a'], $data['option_b'], $data['option_c'], $data['option_d'],
                $data['correct_answer'], $data['explanation'] ?? null,
                $data['points'] ?? 10, $data['order_num'] ?? 0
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
        return Database::update("UPDATE questions SET " . implode(', ', $fields) . " WHERE id = ?", $params);
    }
    
    public static function delete($id) {
        return Database::delete("DELETE FROM questions WHERE id = ?", [$id]);
    }
    
    public static function deleteByQuiz($quizId) {
        return Database::delete("DELETE FROM questions WHERE quiz_id = ?", [$quizId]);
    }
    
    public static function getTotalPoints($quizId) {
        $result = Database::fetch("SELECT SUM(points) as total FROM questions WHERE quiz_id = ?", [$quizId]);
        return $result['total'] ?? 0;
    }
}
