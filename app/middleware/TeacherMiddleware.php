<?php
/**
 * Teacher Middleware
 * Requires user to be teacher or admin
 */

require_once __DIR__ . '/AuthMiddleware.php';

class TeacherMiddleware {
    public static function check() {
        AuthMiddleware::check();
        if (!isTeacher() && !isAdmin()) {
            setFlash('danger', 'Halaman ini hanya untuk Guru.');
            redirect('/public/dashboard/student.php');
        }
    }
}
