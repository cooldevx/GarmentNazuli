-- Perbarui tabel video_tutorials
-- Menambahkan kolom teacher_id dan membuat module_id menjadi nullable

USE garment_nazuli;

-- Cek apakah kolom teacher_id sudah ada
SET @col_exists = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'video_tutorials'
      AND COLUMN_NAME = 'teacher_id'
);

-- Jika kolom teacher_id belum ada, lakukan perubahan
SET @sql = IF(@col_exists = 0,
    CONCAT(
        -- 1. Cari dan drop foreign key constraint untuk module_id (jika ada)
        'SET @fk_name = (SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = "video_tutorials" AND COLUMN_NAME = "module_id" AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1);',
        'SET @drop_fk = IF(@fk_name IS NOT NULL, CONCAT("ALTER TABLE video_tutorials DROP FOREIGN KEY ", @fk_name), "SELECT 1");',
        'PREPARE stmt FROM @drop_fk; EXECUTE stmt; DEALLOCATE PREPARE stmt;',
        
        -- 2. Ubah module_id menjadi nullable
        ' ALTER TABLE video_tutorials MODIFY COLUMN module_id INT(11) UNSIGNED NULL;',
        
        -- 3. Tambahkan kolom teacher_id
        ' ALTER TABLE video_tutorials ADD COLUMN teacher_id INT(11) UNSIGNED NOT NULL AFTER id;',
        
        -- 4. Tambahkan foreign key untuk teacher_id
        ' ALTER TABLE video_tutorials ADD CONSTRAINT fk_videos_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE;',
        
        -- 5. Tambahkan kembali foreign key untuk module_id (dengan ON DELETE SET NULL)
        ' ALTER TABLE video_tutorials ADD CONSTRAINT fk_videos_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL;',
        
        -- 6. Tambahkan index untuk teacher_id
        ' ALTER TABLE video_tutorials ADD INDEX idx_teacher (teacher_id);'
    ),
    'SELECT "Kolom teacher_id sudah ada, tidak ada perubahan yang diperlukan."'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

