<?php
/**
 * Delete Module Handler
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/TeacherMiddleware.php';
require_once APP_PATH . '/controllers/ModuleController.php';

TeacherMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    ModuleController::delete($id);
} else {
    redirect('/public/modules/list.php');
}
