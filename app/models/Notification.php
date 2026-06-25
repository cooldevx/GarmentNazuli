<?php
/**
 * Notification Model
 */

class Notification {
    
    public static function find($id) {
        return Database::fetch("SELECT * FROM notifications WHERE id = ?", [$id]);
    }
    
    public static function byUser($userId, $limit = null) {
        $sql = "SELECT n.*, u.name as sender_name 
                FROM notifications n 
                LEFT JOIN users u ON n.sender_id = u.id 
                WHERE (n.user_id = ? OR n.is_global = 1) 
                ORDER BY n.created_at DESC";
        if ($limit) $sql .= " LIMIT " . intval($limit);
        return Database::fetchAll($sql, [$userId]);
    }
    
    public static function unreadCount($userId) {
        $result = Database::fetch(
            "SELECT COUNT(*) as total FROM notifications 
             WHERE (user_id = ? OR is_global = 1) AND is_read = 0",
            [$userId]
        );
        return $result['total'];
    }
    
    public static function create($data) {
        return Database::insert(
            "INSERT INTO notifications (user_id, sender_id, title, message, type, link, is_global) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [
                $data['user_id'] ?? null, $data['sender_id'] ?? null,
                $data['title'], $data['message'],
                $data['type'] ?? 'system', $data['link'] ?? null,
                $data['is_global'] ?? 0
            ]
        );
    }
    
    public static function markRead($id) {
        return Database::update("UPDATE notifications SET is_read = 1 WHERE id = ?", [$id]);
    }
    
    public static function markAllRead($userId) {
        return Database::update(
            "UPDATE notifications SET is_read = 1 WHERE (user_id = ? OR is_global = 1) AND is_read = 0",
            [$userId]
        );
    }
    
    public static function delete($id) {
        return Database::delete("DELETE FROM notifications WHERE id = ?", [$id]);
    }
    
    /**
     * Send notification to all students when new module is created
     */
    public static function notifyNewModule($moduleId, $senderId) {
        $module = Database::fetch("SELECT title FROM modules WHERE id = ?", [$moduleId]);
        if (!$module) return;
        
        self::create([
            'user_id' => null,
            'sender_id' => $senderId,
            'title' => 'Modul Baru: ' . $module['title'],
            'message' => 'Modul pembelajaran baru telah ditambahkan: "' . $module['title'] . '". Ayo mulai belajar!',
            'type' => 'module_new',
            'link' => '/public/modules/detail.php?id=' . $moduleId,
            'is_global' => 1
        ]);
    }
    
    /**
     * Send notification for new quiz
     */
    public static function notifyNewQuiz($quizId, $senderId) {
        $quiz = Database::fetch("SELECT title FROM quizzes WHERE id = ?", [$quizId]);
        if (!$quiz) return;
        
        self::create([
            'user_id' => null,
            'sender_id' => $senderId,
            'title' => 'Kuis Baru: ' . $quiz['title'],
            'message' => 'Kuis baru telah tersedia: "' . $quiz['title'] . '". Ayo kerjakan!',
            'type' => 'quiz_new',
            'link' => '/public/quiz/take.php?id=' . $quizId,
            'is_global' => 1
        ]);
    }
}
