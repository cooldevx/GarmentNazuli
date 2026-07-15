<?php
/**
 * Admin Middleware (Alias for Teacher)
 * Requires user to be teacher (now admin = teacher)
 */

require_once __DIR__ . '/AuthMiddleware.php';

class AdminMiddleware {
    public static function check() {
        AuthMiddleware::check();
        if (!isTeacher()) {
            setFlash('danger', 'Anda tidak memiliki akses ke halaman ini.');
            redirect('/public/dashboard/student.php');
        }
    }
}
