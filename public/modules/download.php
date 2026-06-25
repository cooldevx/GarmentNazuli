<?php
/**
 * Download Module PDF
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/Module.php';

AuthMiddleware::check();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$module = Module::find($id);

if (!$module || !$module['file_path']) {
    setFlash('danger', 'File tidak tersedia.');
    redirectBack();
}

// Student access check
$user = currentUser();
if ($user['role'] === 'student' && !$module['is_published']) {
    setFlash('warning', 'Modul belum tersedia.');
    redirectBack();
}

$file = UPLOAD_PATH . '/pdf/' . $module['file_path'];

if (file_exists($file)) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . basename($module['title']) . '.pdf"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
} else {
    setFlash('danger', 'File fisik tidak ditemukan di server.');
    redirectBack();
}
