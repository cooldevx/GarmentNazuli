<?php
/**
 * Check and update database for video tutorials
 */
require_once dirname(__DIR__) . '/app/config/app.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cek Database</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 2rem auto; padding: 0 1rem; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 1rem; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Cek Struktur Database</h1>
    <pre>
<?php

try {
    // Cek apakah kolom teacher_id sudah ada
    $check = Database::fetch(
        "SHOW COLUMNS FROM video_tutorials LIKE 'teacher_id'"
    );
    
    if ($check) {
        echo "<span class='success'>✅ Kolom `teacher_id` sudah ada!</span>\n";
    } else {
        echo "<span class='info'>🔧 Kolom `teacher_id` belum ada, menambahkannya...</span>\n";
        
        // 1. Drop foreign key constraint jika ada
        $fkCheck = Database::fetch(
            "SELECT CONSTRAINT_NAME 
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
             WHERE TABLE_SCHEMA = DATABASE() 
               AND TABLE_NAME = 'video_tutorials' 
               AND COLUMN_NAME = 'module_id' 
               AND REFERENCED_TABLE_NAME IS NOT NULL"
        );
        
        if ($fkCheck && $fkCheck['CONSTRAINT_NAME']) {
            echo "Menghapus foreign key " . $fkCheck['CONSTRAINT_NAME'] . "...\n";
            Database::query("ALTER TABLE video_tutorials DROP FOREIGN KEY " . $fkCheck['CONSTRAINT_NAME']);
        }
        
        // 2. Ubah module_id menjadi nullable
        echo "Mengubah `module_id` menjadi nullable...\n";
        Database::query("ALTER TABLE video_tutorials MODIFY COLUMN module_id INT(11) UNSIGNED NULL");
        
        // 3. Tambahkan kolom teacher_id
        echo "Menambahkan kolom `teacher_id`...\n";
        Database::query("ALTER TABLE video_tutorials ADD COLUMN teacher_id INT(11) UNSIGNED NOT NULL AFTER id");
        
        // 4. Tambahkan foreign key teacher_id
        echo "Menambahkan foreign key untuk `teacher_id`...\n";
        Database::query("ALTER TABLE video_tutorials ADD CONSTRAINT fk_videos_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE");
        
        // 5. Tambahkan foreign key module_id kembali dengan ON DELETE SET NULL
        echo "Menambahkan foreign key kembali untuk `module_id`...\n";
        Database::query("ALTER TABLE video_tutorials ADD CONSTRAINT fk_videos_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL");
        
        // 6. Tambahkan index
        echo "Menambahkan index...\n";
        Database::query("ALTER TABLE video_tutorials ADD INDEX idx_teacher (teacher_id)");
        
        // 7. Isi teacher_id dengan user pertama jika ada record kosong
        $emptyTeacher = Database::fetch("SELECT COUNT(*) as cnt FROM video_tutorials WHERE teacher_id IS NULL OR teacher_id = 0");
        if ($emptyTeacher['cnt'] > 0) {
            $firstUser = Database::fetch("SELECT id FROM users WHERE role IN ('admin', 'teacher') ORDER BY id LIMIT 1");
            if ($firstUser) {
                echo "Mengisi `teacher_id` untuk record yang kosong...\n";
                Database::update("UPDATE video_tutorials SET teacher_id = ? WHERE teacher_id IS NULL OR teacher_id = 0", [$firstUser['id']]);
            }
        }
        
        echo "<span class='success'>✅ Database berhasil diupdate!</span>\n";
    }
    
    // Tampilkan struktur tabel
    echo "\nStruktur tabel `video_tutorials` saat ini:\n";
    $columns = Database::fetchAll("SHOW COLUMNS FROM video_tutorials");
    foreach ($columns as $col) {
        echo "- " . $col['Field'] . " (" . $col['Type'] . ") " . ($col['Null'] === 'YES' ? 'NULL' : 'NOT NULL') . "\n";
    }
    
} catch (Exception $e) {
    echo "<span class='error'>❌ Error: " . $e->getMessage() . "</span>\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
?>
    </pre>
    <p><a href="videos/manage.php">Kembali ke Kelola Video</a></p>
</body>
</html>
