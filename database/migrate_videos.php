<?php
/**
 * Script Migrasi Otomatis untuk Tabel video_tutorials
 */

require_once dirname(__DIR__) . '/app/config/app.php';

echo "=== Migrasi Tabel video_tutorials ===\n\n";

try {
    // Cek apakah kolom teacher_id sudah ada
    $checkCol = Database::fetch(
        "SELECT COUNT(*) as exists_col 
         FROM INFORMATION_SCHEMA.COLUMNS 
         WHERE TABLE_SCHEMA = DATABASE() 
           AND TABLE_NAME = 'video_tutorials' 
           AND COLUMN_NAME = 'teacher_id'"
    );
    
    if ($checkCol['exists_col'] > 0) {
        echo "✅ Kolom teacher_id sudah ada.\n";
    } else {
        echo "🔧 Menambahkan kolom teacher_id...\n";
        
        // Cari dan drop foreign key module_id jika ada
        $fkInfo = Database::fetch(
            "SELECT CONSTRAINT_NAME 
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
             WHERE TABLE_SCHEMA = DATABASE() 
               AND TABLE_NAME = 'video_tutorials' 
               AND COLUMN_NAME = 'module_id' 
               AND REFERENCED_TABLE_NAME IS NOT NULL 
             LIMIT 1"
        );
        
        if ($fkInfo && $fkInfo['CONSTRAINT_NAME']) {
            echo "🔧 Menghapus foreign key constraint " . $fkInfo['CONSTRAINT_NAME'] . "...\n";
            Database::query("ALTER TABLE video_tutorials DROP FOREIGN KEY " . $fkInfo['CONSTRAINT_NAME']);
        }
        
        // Tambahkan kolom teacher_id
        Database::query("ALTER TABLE video_tutorials ADD COLUMN teacher_id INT(11) UNSIGNED NOT NULL AFTER id");
        echo "✅ Kolom teacher_id ditambahkan.\n";
        
        // Ubah module_id menjadi nullable
        Database::query("ALTER TABLE video_tutorials MODIFY COLUMN module_id INT(11) UNSIGNED NULL");
        echo "✅ Kolom module_id diubah menjadi nullable.\n";
        
        // Tambahkan foreign key untuk teacher_id
        Database::query("ALTER TABLE video_tutorials ADD CONSTRAINT fk_videos_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE");
        echo "✅ Foreign key fk_videos_teacher ditambahkan.\n";
        
        // Tambahkan kembali foreign key untuk module_id
        Database::query("ALTER TABLE video_tutorials ADD CONSTRAINT fk_videos_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL");
        echo "✅ Foreign key fk_videos_module ditambahkan.\n";
        
        // Tambahkan index untuk teacher_id
        Database::query("ALTER TABLE video_tutorials ADD INDEX idx_teacher (teacher_id)");
        echo "✅ Index idx_teacher ditambahkan.\n";
    }
    
    echo "\n🎉 Migrasi selesai!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}

