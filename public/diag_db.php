<?php
require_once dirname(__DIR__) . '/app/config/app.php';
require_once APP_PATH . '/config/Database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $cols = $pdo->query('DESCRIBE learning_history')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo $c['Field'] . " - " . $c['Type'] . "\n";
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
