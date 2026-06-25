<?php
/**
 * Setting Model
 */

class Setting {
    
    public static function get($key, $userId = null, $default = null) {
        $sql = "SELECT setting_value FROM settings WHERE setting_key = ?";
        $params = [$key];
        
        if ($userId) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        } else {
            $sql .= " AND user_id IS NULL";
        }
        
        $result = Database::fetch($sql, $params);
        return $result ? $result['setting_value'] : $default;
    }
    
    public static function set($key, $value, $userId = null) {
        $existing = Database::fetch(
            "SELECT id FROM settings WHERE setting_key = ? AND " . ($userId ? "user_id = ?" : "user_id IS NULL"),
            $userId ? [$key, $userId] : [$key]
        );
        
        if ($existing) {
            return Database::update(
                "UPDATE settings SET setting_value = ? WHERE id = ?",
                [$value, $existing['id']]
            );
        } else {
            return Database::insert(
                "INSERT INTO settings (user_id, setting_key, setting_value) VALUES (?, ?, ?)",
                [$userId, $key, $value]
            );
        }
    }
    
    public static function getUserSettings($userId) {
        $settings = Database::fetchAll(
            "SELECT setting_key, setting_value FROM settings WHERE user_id = ?",
            [$userId]
        );
        $result = [];
        foreach ($settings as $s) {
            $result[$s['setting_key']] = $s['setting_value'];
        }
        return $result;
    }
    
    public static function getSiteSettings() {
        $settings = Database::fetchAll(
            "SELECT setting_key, setting_value FROM settings WHERE user_id IS NULL"
        );
        $result = [];
        foreach ($settings as $s) {
            $result[$s['setting_key']] = $s['setting_value'];
        }
        return $result;
    }
    
    public static function delete($key, $userId = null) {
        $sql = "DELETE FROM settings WHERE setting_key = ?";
        $params = [$key];
        if ($userId) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }
        return Database::delete($sql, $params);
    }
}
