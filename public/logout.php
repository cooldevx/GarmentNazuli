<?php
/**
 * Logout handler
 */
require_once dirname(__DIR__) . '/app/config/app.php';
require_once APP_PATH . '/controllers/AuthController.php';

AuthController::logout();
