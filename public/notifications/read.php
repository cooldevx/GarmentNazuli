<?php
/**
 * Read Notification Handler
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/controllers/NotificationController.php';

AuthMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    NotificationController::read(intval($_POST['id']));
} else {
    redirectBack();
}
