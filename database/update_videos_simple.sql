-- Perbarui tabel video_tutorials (Versi Sederhana)
-- Menambahkan kolom teacher_id dan membuat module_id menjadi nullable

USE garment_nazuli;

-- Langkah 1: Tambahkan kolom teacher_id terlebih dahulu (jika belum ada)
-- Kita cek terlebih dahulu apakah kolom sudah ada
-- Jika Anda mendapatkan error bahwa kolom sudah ada, lewati langkah ini
ALTER TABLE video_tutorials ADD COLUMN teacher_id INT(11) UNSIGNED NOT NULL AFTER id;

-- Langkah 2: Tambahkan foreign key dan index untuk teacher_id
ALTER TABLE video_tutorials 
    ADD CONSTRAINT fk_videos_teacher 
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE video_tutorials ADD INDEX idx_teacher (teacher_id);

-- Langkah 3: Ubah module_id menjadi nullable (jika belum)
ALTER TABLE video_tutorials MODIFY COLUMN module_id INT(11) UNSIGNED NULL;

-- Catatan: Jika Anda mendapatkan error tentang foreign key pada module_id,
-- Anda bisa melihat nama constraint terlebih dahulu dengan query ini:
-- SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
-- WHERE TABLE_SCHEMA = 'garment_nazuli' 
--   AND TABLE_NAME = 'video_tutorials' 
--   AND COLUMN_NAME = 'module_id';
