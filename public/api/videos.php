<?php
/**
 * API Endpoint: Videos List
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/models/VideoTutorial.php';

header('Content-Type: application/json');

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
$videos = VideoTutorial::all(true); // get published videos

echo json_encode([
    'success' => true,
    'data' => $videos
]);
