<?php
/**
 * NotificationController
 */
require_once dirname(__DIR__) . '/config/app.php';
require_once APP_PATH . '/models/Notification.php';

class NotificationController {

    /**
     * Mark single notification as read
     */
    public static function read($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $user = currentUser();
        Notification::markRead($id);
        
        // Optional: redirect to link if provided in POST
        $link = $_POST['link'] ?? '';
        if ($link) {
            redirect($link);
        } else {
            redirectBack();
        }
    }
    
    /**
     * Mark all as read
     */
    public static function readAll() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $user = currentUser();
        Database::update("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0", [$user['id']]);
        
        setFlash('success', 'Semua notifikasi ditandai sudah dibaca.');
        redirectBack();
    }
}
