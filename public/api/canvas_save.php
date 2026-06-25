<?php
/**
 * API Proxy for Pattern Canvas Image Saving
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/controllers/PatternController.php';

PatternController::savePractice();
