<?php
/**
 * API Proxy for Pattern Saving (to keep URL clean for JS fetch)
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/controllers/PatternController.php';

// Route based on request action or URI if needed
// Here we just use the Controller directly.
PatternController::saveCalculation();
