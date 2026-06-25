<?php
/**
 * User Model
 */

class User {
    
    public static function find($id) {
        return Database::fetch("SELECT * FROM users WHERE id = ?", [$id]);
    }
    
    public static function findByEmail($email) {
        return Database::fetch("SELECT * FROM users WHERE email = ?", [$email]);
    }
    
    public static function all($role = null, $limit = null, $offset = 0) {
        $sql = "SELECT * FROM users";
        $params = [];
        
        if ($role) {
            $sql .= " WHERE role = ?";
            $params[] = $role;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }
        
        return Database::fetchAll($sql, $params);
    }
    
    public static function count($role = null) {
        $sql = "SELECT COUNT(*) as total FROM users";
        $params = [];
        if ($role) {
            $sql .= " WHERE role = ?";
            $params[] = $role;
        }
        $result = Database::fetch($sql, $params);
        return $result['total'];
    }
    
    public static function update($id, $data) {
        $fields = [];
        $params = [];
        
        foreach ($data as $key => $value) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
        
        $params[] = $id;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        return Database::update($sql, $params);
    }
    
    public static function delete($id) {
        return Database::delete("DELETE FROM users WHERE id = ?", [$id]);
    }
    
    public static function updatePassword($id, $newPassword) {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        return Database::update("UPDATE users SET password = ? WHERE id = ?", [$hashed, $id]);
    }
    
    public static function updatePhoto($id, $photoPath) {
        return Database::update("UPDATE users SET photo = ? WHERE id = ?", [$photoPath, $id]);
    }
    
    public static function getStreak($id) {
        return Database::fetch(
            "SELECT streak_count, last_streak_date, longest_streak FROM users WHERE id = ?", 
            [$id]
        );
    }
}
