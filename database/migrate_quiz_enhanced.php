<?php
/**
 * Database Migration for Enhanced Quiz Features
 */
error_reporting(E_ALL & ~E_WARNING);
ini_set('display_errors', 0);

require_once dirname(__DIR__) . '/app/config/database.php';

echo "=== Migration: Enhancing Quiz Features...\n";

try {
    // 1. Add question_type to questions table
    echo "1. Adding question_type to questions table...\n";
    $checkCol = Database::fetch("SHOW COLUMNS FROM questions LIKE 'question_type'");
    if (!$checkCol) {
        Database::update("ALTER TABLE questions ADD COLUMN question_type ENUM('multiple_choice','multi_select','true_false','drag_and_drop','drag_drop','dropdown','categorize','match','match_image') DEFAULT 'multiple_choice' AFTER question_image");
        echo "   ✓ Added question_type column\n";
    } else {
        echo "   - question_type already exists\n";
    }

    // 1b. Ensure enum list contains every value the application actually writes
    //     (the app stores 'drag_and_drop', 'dropdown', 'categorize' and 'match')
    echo "\n1b. Ensuring question_type enum is up to date...\n";
    Database::update("ALTER TABLE questions MODIFY COLUMN question_type ENUM('multiple_choice','multi_select','true_false','drag_and_drop','drag_drop','dropdown','categorize','match','match_image') DEFAULT 'multiple_choice'");
    echo "   ✓ question_type enum synced (multiple_choice, multi_select, true_false, drag_and_drop, dropdown, categorize, match)\n";

    // 2. Add option_e, option_f (for multi-select/multi-match etc.)
    echo "\n2. Adding option_e, option_f to questions table...\n";
    $checkE = Database::fetch("SHOW COLUMNS FROM questions LIKE 'option_e'");
    if (!$checkE) {
        Database::update("ALTER TABLE questions ADD COLUMN option_e TEXT AFTER option_d");
        echo "   ✓ Added option_e column\n";
    }
    $checkF = Database::fetch("SHOW COLUMNS FROM questions LIKE 'option_f'");
    if (!$checkF) {
        Database::update("ALTER TABLE questions ADD COLUMN option_f TEXT AFTER option_e");
        echo "   ✓ Added option_f column\n";
    }

    // 3. Add question_data (JSON for complex questions)
    echo "\n3. Adding question_data (JSON) to questions table...\n";
    $checkData = Database::fetch("SHOW COLUMNS FROM questions LIKE 'question_data'");
    if (!$checkData) {
        Database::update("ALTER TABLE questions ADD COLUMN question_data JSON AFTER question_type");
        echo "   ✓ Added question_data column\n";
    } else {
        echo "   - question_data already exists\n";
    }

    // 4. Add allow_partial_score (for multi-select)
    echo "\n4. Adding allow_partial_score to quizzes table...\n";
    $checkPartial = Database::fetch("SHOW COLUMNS FROM questions LIKE 'allow_partial_score'");
    if (!$checkPartial) {
        Database::update("ALTER TABLE questions ADD COLUMN allow_partial_score TINYINT(1) DEFAULT 0 AFTER correct_answer");
        echo "   ✓ Added allow_partial_score column\n";
    } else {
        echo "   - allow_partial_score already exists\n";
    }

    // 5. Add is_published to quizzes if not exists (from previous changes)
    echo "\n5. Adding is_published to quizzes table...\n";
    $checkPub = Database::fetch("SHOW COLUMNS FROM quizzes LIKE 'is_published'");
    if (!$checkPub) {
        Database::update("ALTER TABLE quizzes ADD COLUMN is_published TINYINT(1) DEFAULT 1 AFTER is_active");
        echo "   ✓ Added is_published column\n";
    } else {
        echo "   - is_published already exists\n";
    }

    echo "\n✅ Migration complete! Quiz features enhanced successfully.\n";

} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
