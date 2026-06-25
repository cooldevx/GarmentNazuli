<?php
/**
 * View Module PDF in Browser
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/Module.php';

AuthMiddleware::check();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$module = Module::find($id);

if (!$module) {
    setFlash('danger', 'Modul tidak ditemukan.');
    redirect('/public/modules/list.php');
}

// Access check for students
$user = currentUser();
if ($user['role'] === 'student' && !$module['is_published']) {
    setFlash('warning', 'Modul ini belum tersedia.');
    redirect('/public/modules/list.php');
}

if (!$module['file_path']) {
    setFlash('warning', 'Modul ini tidak memiliki file PDF.');
    redirect("/public/modules/detail.php?id=$id");
}

$filePath = UPLOAD_PATH . '/pdf/' . $module['file_path'];

if (!file_exists($filePath)) {
    setFlash('danger', 'File PDF tidak ditemukan.');
    redirect("/public/modules/detail.php?id=$id");
}

// Set headers to display PDF in browser
header('Content-type: application/pdf');
header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
header('Content-Length: ' . filesize($filePath));
header('Accept-Ranges: bytes');
readfile($filePath);
exit;
