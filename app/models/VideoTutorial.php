<?php
/**
 * VideoTutorial Model
 */

class VideoTutorial {
    
    public static function find($id) {
        return Database::fetch(
            "SELECT v.*, m.title as module_title, u.name as teacher_name FROM video_tutorials v 
             LEFT JOIN modules m ON v.module_id = m.id 
             LEFT JOIN users u ON v.teacher_id = u.id 
             WHERE v.id = ?", [$id]
        );
    }
    
    public static function byModule($moduleId) {
        return Database::fetchAll(
            "SELECT * FROM video_tutorials WHERE module_id = ? ORDER BY order_num ASC",
            [$moduleId]
        );
    }
    
    public static function byTeacher($teacherId) {
        return Database::fetchAll(
            "SELECT v.*, m.title as module_title FROM video_tutorials v 
             LEFT JOIN modules m ON v.module_id = m.id 
             WHERE v.teacher_id = ? ORDER BY v.created_at DESC",
            [$teacherId]
        );
    }
    
    public static function all($limit = null) {
        $sql = "SELECT v.*, m.title as module_title, u.name as teacher_name FROM video_tutorials v 
                LEFT JOIN modules m ON v.module_id = m.id 
                LEFT JOIN users u ON v.teacher_id = u.id 
                ORDER BY v.created_at DESC";
        if ($limit) $sql .= " LIMIT " . intval($limit);
        return Database::fetchAll($sql);
    }
    
    public static function count() {
        $result = Database::fetch("SELECT COUNT(*) as total FROM video_tutorials");
        return $result['total'];
    }
    
    public static function create($data) {
        return Database::insert(
            "INSERT INTO video_tutorials (teacher_id, module_id, title, description, video_url, video_type, thumbnail, duration, materials, tools_needed, pattern_recommendation, additional_notes, order_num) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['teacher_id'], $data['module_id'], $data['title'], $data['description'] ?? '',
                $data['video_url'], $data['video_type'] ?? 'youtube',
                $data['thumbnail'] ?? null, $data['duration'] ?? null,
                $data['materials'] ?? null, $data['tools_needed'] ?? null,
                $data['pattern_recommendation'] ?? null, $data['additional_notes'] ?? null,
                $data['order_num'] ?? 0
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
        return Database::update("UPDATE video_tutorials SET " . implode(', ', $fields) . " WHERE id = ?", $params);
    }
    
    public static function delete($id) {
        return Database::delete("DELETE FROM video_tutorials WHERE id = ?", [$id]);
    }
    
    public static function incrementView($id) {
        return Database::update("UPDATE video_tutorials SET view_count = view_count + 1 WHERE id = ?", [$id]);
    }
}
