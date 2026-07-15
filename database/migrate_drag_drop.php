<?php
/**
 * Migration for Drag and Drop Image Matching Questions
 */
error_reporting(E_ALL & ~E_WARNING);
ini_set('display_errors', 0);

require_once dirname(__DIR__) . '/app/config/database.php';

echo "=== Migration: Adding Drag and Drop Support ===\n";

try {
    // Check if question_data column exists (it should from previous migration)
    $checkCol = Database::fetch("SHOW COLUMNS FROM questions LIKE 'question_data'");
    if (!$checkCol) {
        Database::update("ALTER TABLE questions ADD COLUMN question_data JSON AFTER question_type");
        echo "✓ Added question_data column\n";
    }
    
    // Also add support for storing images (make sure upload directories exist)
    $uploadDir = dirname(__DIR__) . '/uploads/quiz_images';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
        echo "✓ Created upload directory: uploads/quiz_images\n";
    }
    
    echo "\n✅ Migration complete! Drag and drop support is ready.\n";
    
} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
