<?php
/**
 * Script Migrasi Otomatis via Browser
 */

require_once dirname(__DIR__) . '/app/config/app.php';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Migrasi Database - Video Tutorial</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 2rem auto; padding: 0 1rem; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 1rem; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Migrasi Tabel video_tutorials</h1>
    <pre>
<?php

try {
    echo "=== Memulai Migrasi ===\n\n";
    
    // Cek apakah kolom teacher_id sudah ada
    $checkCol = Database::fetch(
        "SELECT COUNT(*) as exists_col 
         FROM INFORMATION_SCHEMA.COLUMNS 
         WHERE TABLE_SCHEMA = DATABASE() 
           AND TABLE_NAME = 'video_tutorials' 
           AND COLUMN_NAME = 'teacher_id'"
    );
    
    if ($checkCol['exists_col'] > 0) {
        echo "<span class='success'>✅ Kolom teacher_id sudah ada.</span>\n";
    } else {
        echo "<span class='info'>🔧 Menambahkan kolom teacher_id...</span>\n";
        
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
            echo "<span class='info'>🔧 Menghapus foreign key constraint " . $fkInfo['CONSTRAINT_NAME'] . "...</span>\n";
            Database::query("ALTER TABLE video_tutorials DROP FOREIGN KEY " . $fkInfo['CONSTRAINT_NAME']);
        }
        
        // Tambahkan kolom teacher_id
        Database::query("ALTER TABLE video_tutorials ADD COLUMN teacher_id INT(11) UNSIGNED NOT NULL AFTER id");
        echo "<span class='success'>✅ Kolom teacher_id ditambahkan.</span>\n";
        
        // Ubah module_id menjadi nullable
        Database::query("ALTER TABLE video_tutorials MODIFY COLUMN module_id INT(11) UNSIGNED NULL");
        echo "<span class='success'>✅ Kolom module_id diubah menjadi nullable.</span>\n";
        
        // Tambahkan foreign key untuk teacher_id
        Database::query("ALTER TABLE video_tutorials ADD CONSTRAINT fk_videos_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE");
        echo "<span class='success'>✅ Foreign key fk_videos_teacher ditambahkan.</span>\n";
        
        // Tambahkan kembali foreign key untuk module_id
        Database::query("ALTER TABLE video_tutorials ADD CONSTRAINT fk_videos_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL");
        echo "<span class='success'>✅ Foreign key fk_videos_module ditambahkan.</span>\n";
        
        // Tambahkan index untuk teacher_id
        Database::query("ALTER TABLE video_tutorials ADD INDEX idx_teacher (teacher_id)");
        echo "<span class='success'>✅ Index idx_teacher ditambahkan.</span>\n";
    }
    
    echo "\n<span class='success'>🎉 Migrasi selesai!</span>\n";
    
} catch (Exception $e) {
    echo "<span class='error'>❌ Error: " . $e->getMessage() . "</span>\n";
    exit(1);
}
?>
    </pre>
    <p><a href="index.php">Kembali ke Halaman Utama</a></p>
</body>
</html>
