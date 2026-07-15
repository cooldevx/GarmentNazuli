<?php
/**
 * Migration: Add option images to questions table
 */
require_once dirname(__DIR__) . '/app/config/app.php';

echo "=== Menambahkan kolom gambar pilihan jawaban pada tabel questions ===\n";
echo "=============================================================\n\n";

try {
    // Add columns for option images
    $columns = [
        'option_a_image',
        'option_b_image', 
        'option_c_image',
        'option_d_image'
    ];
    
    foreach ($columns as $column) {
        echo "Menambahkan kolom $column...\n";
        Database::query("ALTER TABLE questions ADD COLUMN $column VARCHAR(255) DEFAULT NULL AFTER question_image");
        echo "✓ Kolom $column berhasil ditambahkan\n";
    }
    
    echo "\n=== Migrasi selesai! ===\n";
    echo "Sekarang Anda bisa menambahkan gambar pada pertanyaan dan pilihan jawaban kuis.\n";
    
} catch (Exception $e) {
    // If column already exists, ignore error
    if (strpos($e->getMessage(), 'Duplicate column name') === false) {
        echo "❌ Error: " . $e->getMessage() . "\n";
        exit(1);
    } else {
        echo "⚠️ Kolom sudah ada, melewati...\n";
    }
}
