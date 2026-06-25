<?php
/**
 * API Endpoint: Chatbot
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/controllers/AIChatController.php';

AIChatController::getResponse();
