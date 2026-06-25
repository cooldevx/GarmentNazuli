<?php
/**
 * API Endpoint: Modules List
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/models/Module.php';

header('Content-Type: application/json');

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
$modules = Module::all(true); // get published modules

echo json_encode([
    'success' => true,
    'data' => $modules
]);
