<?php
/**
 * Admin Middleware
 * Requires user to be admin
 */

require_once __DIR__ . '/AuthMiddleware.php';

class AdminMiddleware {
    public static function check() {
        AuthMiddleware::check();
        if (!isAdmin()) {
            setFlash('danger', 'Anda tidak memiliki akses ke halaman ini.');
            redirect('/public/dashboard/student.php');
        }
    }
}
