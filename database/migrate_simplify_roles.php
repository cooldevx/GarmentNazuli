<?php
/**
 * Migration: Simplify Roles (Admin + Teacher = Teacher)
 * Changes role ENUM and migrate admin -> teacher
 */

require_once dirname(__DIR__) . '/app/config/app.php';

echo "=== Migrasi Role: Admin + Teacher = Teacher\n";
echo "=========================================\n\n";

try {
    // Step 1: Update existing admin users to teacher
    echo "[1] Memperbarui user dengan role 'admin' menjadi 'teacher'...\n";
    $adminCount = Database::update("UPDATE users SET role = 'teacher' WHERE role = 'admin'");
    echo "✓ {$adminCount} user diperbarui.\n\n";
    
    // Step 2: Modify ENUM column
    echo "[2] Mengubah struktur kolom role...\n";
    // First, disable strict mode temporarily
    Database::update("SET SESSION sql_mode = ''");
    
    // Update ENUM
    Database::update("ALTER TABLE users MODIFY COLUMN role ENUM('teacher','student') NOT NULL DEFAULT 'student'");
    echo "✓ Kolom role berhasil diubah.\n\n";
    
    echo "=== Migrasi selesai! ✅\n";
    echo "Sekarang hanya ada 2 role: Guru (teacher) dan Siswa (student).\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
