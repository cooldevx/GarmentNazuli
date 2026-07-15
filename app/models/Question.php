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
            "INSERT INTO questions (quiz_id, question_text, question_image, question_type, question_data, option_a, option_a_image, option_b, option_b_image, option_c, option_c_image, option_d, option_d_image, option_e, option_f, correct_answer, allow_partial_score, explanation, points, order_num) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['quiz_id'], $data['question_text'], $data['question_image'] ?? null,
                $data['question_type'] ?? 'multiple_choice', $data['question_data'] ?? null,
                $data['option_a'], $data['option_a_image'] ?? null,
                $data['option_b'], $data['option_b_image'] ?? null,
                $data['option_c'], $data['option_c_image'] ?? null,
                $data['option_d'], $data['option_d_image'] ?? null,
                $data['option_e'] ?? null, $data['option_f'] ?? null,
                $data['correct_answer'], $data['allow_partial_score'] ?? 0,
                $data['explanation'] ?? null, $data['points'] ?? 10, $data['order_num'] ?? 0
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
