<?php
require_once dirname(__DIR__) . '/app/config/app.php';

echo "Memulai migrasi tabel quizzes...\n";

try {
    $db = Database::getInstance();
    
    // Cek apakah kolom game_reading_time sudah ada
    $checkReading = $db->query("SHOW COLUMNS FROM quizzes LIKE 'game_reading_time'")->fetch();
    if (!$checkReading) {
        $db->query("ALTER TABLE quizzes ADD COLUMN game_reading_time INT DEFAULT 5 AFTER is_published");
        echo "✅ Kolom 'game_reading_time' berhasil ditambahkan.\n";
    } else {
        echo "ℹ️ Kolom 'game_reading_time' sudah ada.\n";
    }
    
    // Cek apakah kolom game_answer_time sudah ada
    $checkAnswer = $db->query("SHOW COLUMNS FROM quizzes LIKE 'game_answer_time'")->fetch();
    if (!$checkAnswer) {
        $db->query("ALTER TABLE quizzes ADD COLUMN game_answer_time INT DEFAULT 10 AFTER game_reading_time");
        echo "✅ Kolom 'game_answer_time' berhasil ditambahkan.\n";
    } else {
        echo "ℹ️ Kolom 'game_answer_time' sudah ada.\n";
    }

    echo "Migrasi berhasil diselesaikan!\n";
} catch (Exception $e) {
    echo "❌ Error migrasi: " . $e->getMessage() . "\n";
}
