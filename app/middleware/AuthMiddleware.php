<?php
/**
 * Auth Middleware
 * Requires user to be logged in
 */

require_once dirname(dirname(__DIR__)) . '/app/config/app.php';

class AuthMiddleware {
    public static function check() {
        if (!isLoggedIn()) {
            setFlash('warning', 'Silakan login terlebih dahulu.');
            redirect('/public/login.php');
        }
        
        // Refresh user data from database
        $user = Database::fetch("SELECT * FROM users WHERE id = ? AND is_active = 1", [$_SESSION['user_id']]);
        if (!$user) {
            session_destroy();
            setFlash('danger', 'Akun Anda tidak aktif atau tidak ditemukan.');
            redirect('/public/login.php');
        }
        $_SESSION['user'] = $user;
    }
    
    public static function guest() {
        if (isLoggedIn()) {
            $user = currentUser();
            switch ($user['role']) {
                case 'admin':
                    redirect('/public/dashboard/admin.php');
                    break;
                case 'teacher':
                    redirect('/public/dashboard/teacher.php');
                    break;
                default:
                    redirect('/public/dashboard/student.php');
                    break;
            }
        }
    }
}
