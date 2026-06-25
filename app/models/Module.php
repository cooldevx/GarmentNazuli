<?php
/**
 * Module Model
 */

class Module {
    
    public static function find($id) {
        return Database::fetch(
            "SELECT m.*, u.name as teacher_name FROM modules m 
             LEFT JOIN users u ON m.teacher_id = u.id WHERE m.id = ?", [$id]
        );
    }
    
    public static function findBySlug($slug) {
        return Database::fetch(
            "SELECT m.*, u.name as teacher_name FROM modules m 
             LEFT JOIN users u ON m.teacher_id = u.id WHERE m.slug = ?", [$slug]
        );
    }
    
    public static function all($published = true, $limit = null, $offset = 0) {
        $sql = "SELECT m.*, u.name as teacher_name FROM modules m 
                LEFT JOIN users u ON m.teacher_id = u.id";
        $params = [];
        
        if ($published) {
            $sql .= " WHERE m.is_published = 1";
        }
        
        $sql .= " ORDER BY m.order_num ASC, m.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        }
        
        return Database::fetchAll($sql, $params);
    }
    
    public static function byTeacher($teacherId) {
        return Database::fetchAll(
            "SELECT * FROM modules WHERE teacher_id = ? ORDER BY order_num ASC, created_at DESC",
            [$teacherId]
        );
    }
    
    public static function count($published = null) {
        $sql = "SELECT COUNT(*) as total FROM modules";
        $params = [];
        if ($published !== null) {
            $sql .= " WHERE is_published = ?";
            $params[] = $published ? 1 : 0;
        }
        $result = Database::fetch($sql, $params);
        return $result['total'];
    }
    
    public static function create($data) {
        return Database::insert(
            "INSERT INTO modules (title, slug, description, content, file_path, thumbnail, category, difficulty, teacher_id, order_num, is_published) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['title'], $data['slug'], $data['description'], $data['content'],
                $data['file_path'] ?? null, $data['thumbnail'] ?? null,
                $data['category'] ?? null, $data['difficulty'] ?? 'beginner',
                $data['teacher_id'], $data['order_num'] ?? 0, $data['is_published'] ?? 0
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
        return Database::update("UPDATE modules SET " . implode(', ', $fields) . " WHERE id = ?", $params);
    }
    
    public static function delete($id) {
        return Database::delete("DELETE FROM modules WHERE id = ?", [$id]);
    }
    
    public static function incrementView($id) {
        return Database::update("UPDATE modules SET view_count = view_count + 1 WHERE id = ?", [$id]);
    }
    
    public static function search($keyword) {
        $keyword = "%$keyword%";
        return Database::fetchAll(
            "SELECT m.*, u.name as teacher_name FROM modules m 
             LEFT JOIN users u ON m.teacher_id = u.id 
             WHERE m.is_published = 1 AND (m.title LIKE ? OR m.description LIKE ? OR m.category LIKE ?) 
             ORDER BY m.order_num ASC",
            [$keyword, $keyword, $keyword]
        );
    }
    
    public static function getCategories() {
        return Database::fetchAll(
            "SELECT DISTINCT category FROM modules WHERE category IS NOT NULL AND is_published = 1 ORDER BY category"
        );
    }
}
