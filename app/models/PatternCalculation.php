<?php
/**
 * PatternCalculation Model
 */

class PatternCalculation {
    
    public static function find($id) {
        return Database::fetch("SELECT * FROM pattern_calculations WHERE id = ?", [$id]);
    }
    
    public static function byUser($userId, $limit = null) {
        $sql = "SELECT * FROM pattern_calculations WHERE user_id = ? ORDER BY created_at DESC";
        if ($limit) $sql .= " LIMIT " . intval($limit);
        return Database::fetchAll($sql, [$userId]);
    }
    
    public static function create($data) {
        return Database::insert(
            "INSERT INTO pattern_calculations (user_id, pattern_type, pattern_name, measurements, results, notes) VALUES (?, ?, ?, ?, ?, ?)",
            [
                $data['user_id'], $data['pattern_type'], $data['pattern_name'] ?? null,
                json_encode($data['measurements']), json_encode($data['results'] ?? []),
                $data['notes'] ?? null
            ]
        );
    }

    public static function update($id, $data) {
        return Database::update(
            "UPDATE pattern_calculations SET pattern_type = ?, pattern_name = ?, measurements = ?, results = ?, notes = ? WHERE id = ?",
            [
                $data['pattern_type'], $data['pattern_name'] ?? null,
                json_encode($data['measurements']), json_encode($data['results'] ?? []),
                $data['notes'] ?? null, $id
            ]
        );
    }
    
    public static function delete($id) {
        return Database::delete("DELETE FROM pattern_calculations WHERE id = ?", [$id]);
    }
    
    public static function count($userId = null) {
        $sql = "SELECT COUNT(*) as total FROM pattern_calculations";
        $params = [];
        if ($userId) {
            $sql .= " WHERE user_id = ?";
            $params[] = $userId;
        }
        $result = Database::fetch($sql, $params);
        return $result['total'];
    }
}
