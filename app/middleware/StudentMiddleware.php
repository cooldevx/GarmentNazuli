<?php
/**
 * Student Middleware
 * Requires user to be student
 */

require_once __DIR__ . '/AuthMiddleware.php';

class StudentMiddleware {
    public static function check() {
        AuthMiddleware::check();
        if (!isStudent() && !isAdmin()) {
            setFlash('danger', 'Halaman ini hanya untuk Siswa.');
            redirectBack();
        }
    }
}
