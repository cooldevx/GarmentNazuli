<?php
// Disable session for this script
define('NO_SESSION', true);
require_once __DIR__ . '/../app/config/database.php';

try {
    // Add is_published column to quizzes
    $sql = "ALTER TABLE `quizzes` 
            ADD COLUMN `is_published` TINYINT(1) DEFAULT 0 
            AFTER `is_active`";
    
    try {
        Database::query($sql);
        echo "✅ Kolom is_published berhasil ditambahkan ke tabel quizzes\n";
    } catch (PDOException $e) {
        // Check if column already exists
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "ℹ️  Kolom is_published sudah ada di tabel quizzes\n";
        } else {
            throw $e;
        }
    }
    
    // Copy is_active value to is_published for existing records
    $sql2 = "UPDATE `quizzes` SET `is_published` = `is_active` WHERE `is_published` = 0";
    Database::query($sql2);
    
    echo "✅ Data existing berhasil disinkronisasi\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
