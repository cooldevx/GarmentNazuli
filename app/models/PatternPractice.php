<?php
/**
 * PatternPractice Model
 */

class PatternPractice {
    
    public static function find($id) {
        return Database::fetch("SELECT * FROM pattern_practices WHERE id = ?", [$id]);
    }
    
    public static function byUser($userId, $limit = null) {
        $sql = "SELECT * FROM pattern_practices WHERE user_id = ? ORDER BY created_at DESC";
        if ($limit) $sql .= " LIMIT " . intval($limit);
        return Database::fetchAll($sql, [$userId]);
    }
    
    public static function create($data) {
        return Database::insert(
            "INSERT INTO pattern_practices (user_id, title, canvas_data, reference_pattern, pattern_type, score, feedback, time_spent) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['user_id'], $data['title'] ?? 'Untitled', $data['canvas_data'] ?? null,
                $data['reference_pattern'] ?? null, $data['pattern_type'] ?? null,
                $data['score'] ?? null, $data['feedback'] ?? null, $data['time_spent'] ?? 0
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
        return Database::update("UPDATE pattern_practices SET " . implode(', ', $fields) . " WHERE id = ?", $params);
    }
    
    public static function delete($id) {
        return Database::delete("DELETE FROM pattern_practices WHERE id = ?", [$id]);
    }
    
    public static function count($userId = null) {
        $sql = "SELECT COUNT(*) as total FROM pattern_practices";
        $params = [];
        if ($userId) {
            $sql .= " WHERE user_id = ?";
            $params[] = $userId;
        }
        $result = Database::fetch($sql, $params);
        return $result['total'];
    }
}
