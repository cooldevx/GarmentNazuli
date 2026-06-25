<?php
/**
 * LearningHistory Model
 */

class LearningHistory {
    
    public static function log($userId, $actionType, $moduleId = null, $videoId = null, $pageUrl = null, $duration = 0) {
        return Database::insert(
            "INSERT INTO learning_history (user_id, module_id, video_id, action_type, page_url, duration) VALUES (?, ?, ?, ?, ?, ?)",
            [$userId, $moduleId, $videoId, $actionType, $pageUrl, $duration]
        );
    }
    
    public static function byUser($userId, $limit = null) {
        $sql = "SELECT lh.*, m.title as module_title 
                FROM learning_history lh 
                LEFT JOIN modules m ON lh.module_id = m.id 
                WHERE lh.user_id = ? ORDER BY lh.accessed_at DESC";
        if ($limit) $sql .= " LIMIT " . intval($limit);
        return Database::fetchAll($sql, [$userId]);
    }
    
    public static function getAccessCount($userId, $days = 30) {
        $result = Database::fetch(
            "SELECT COUNT(*) as total FROM learning_history 
             WHERE user_id = ? AND accessed_at >= DATE_SUB(NOW(), INTERVAL ? DAY)",
            [$userId, $days]
        );
        return $result['total'];
    }
    
    public static function getDailyActivity($userId, $days = 30) {
        return Database::fetchAll(
            "SELECT DATE(accessed_at) as date, COUNT(*) as count, 
                    SUM(duration) as total_duration
             FROM learning_history 
             WHERE user_id = ? AND accessed_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
             GROUP BY DATE(accessed_at) ORDER BY date ASC",
            [$userId, $days]
        );
    }
    
    public static function getModuleAccessCount($userId) {
        return Database::fetchAll(
            "SELECT m.title, COUNT(*) as access_count, MAX(lh.accessed_at) as last_access
             FROM learning_history lh 
             LEFT JOIN modules m ON lh.module_id = m.id 
             WHERE lh.user_id = ? AND lh.action_type = 'view_module' AND m.id IS NOT NULL
             GROUP BY m.id ORDER BY access_count DESC",
            [$userId]
        );
    }
    
    public static function getTotalStudyTime($userId) {
        $result = Database::fetch(
            "SELECT SUM(duration) as total FROM learning_history WHERE user_id = ?",
            [$userId]
        );
        return $result['total'] ?? 0;
    }
    
    public static function getActiveStudents($days = 7) {
        return Database::fetchAll(
            "SELECT u.id, u.name, u.photo, COUNT(*) as activity_count, MAX(lh.accessed_at) as last_active
             FROM learning_history lh 
             LEFT JOIN users u ON lh.user_id = u.id 
             WHERE lh.accessed_at >= DATE_SUB(NOW(), INTERVAL ? DAY) AND u.role = 'student'
             GROUP BY u.id ORDER BY activity_count DESC",
            [$days]
        );
    }
    
    public static function getStudentReport($userId) {
        return [
            'total_access' => self::getAccessCount($userId, 365),
            'total_study_time' => self::getTotalStudyTime($userId),
            'daily_activity' => self::getDailyActivity($userId),
            'module_access' => self::getModuleAccessCount($userId),
            'recent_activity' => self::byUser($userId, 20)
        ];
    }
}
