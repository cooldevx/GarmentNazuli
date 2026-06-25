<?php
/**
 * UserController
 */
require_once dirname(__DIR__) . '/config/app.php';
require_once APP_PATH . '/models/User.php';

class UserController {

    /**
     * Update user profile
     */
    public static function updateProfile() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $user = currentUser();
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verifyCsrf($csrf)) {
            setFlash('danger', 'Token keamanan tidak valid.');
            redirectBack();
        }
        
        if (empty($name) || empty($email)) {
            setFlash('danger', 'Nama dan Email harus diisi.');
            redirectBack();
        }
        
        // Handle photo upload
        $photo = $user['photo'];
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ALLOWED_IMAGE_TYPES;
            $file = $_FILES['photo'];
            
            if (!in_array($file['type'], $allowedTypes)) {
                setFlash('danger', 'Format foto tidak didukung (gunakan JPG, PNG, WEBP).');
                redirectBack();
            }
            
            if ($file['size'] > 2 * 1024 * 1024) { // 2MB
                setFlash('danger', 'Ukuran foto maksimal 2MB.');
                redirectBack();
            }
            
            // Ensure dir exists
            if (!is_dir(UPLOAD_PATH . '/avatars')) {
                mkdir(UPLOAD_PATH . '/avatars', 0755, true);
            }
            
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid('avatar_') . '.' . $ext;
            
            if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . '/avatars/' . $filename)) {
                // Delete old
                if ($photo && file_exists(UPLOAD_PATH . '/avatars/' . $photo)) {
                    unlink(UPLOAD_PATH . '/avatars/' . $photo);
                }
                $photo = $filename;
            }
        }
        
        // Update DB
        $query = "UPDATE users SET name = :name, email = :email, photo = :photo WHERE id = :id";
        Database::query($query, [
            'name' => $name,
            'email' => $email,
            'photo' => $photo,
            'id' => $user['id']
        ]);
        
        // Update Session
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['photo'] = $photo;
        
        setFlash('success', 'Profil berhasil diperbarui.');
        redirectBack();
    }
    
    /**
     * Update Password
     */
    public static function updatePassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $user = currentUser();
        $old_pass = $_POST['old_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $conf_pass = $_POST['confirm_password'] ?? '';
        
        if (empty($old_pass) || empty($new_pass)) {
            setFlash('danger', 'Semua kolom password harus diisi.');
            redirectBack();
        }
        
        if ($new_pass !== $conf_pass) {
            setFlash('danger', 'Konfirmasi password tidak cocok.');
            redirectBack();
        }
        
        if (strlen($new_pass) < 6) {
            setFlash('danger', 'Password baru minimal 6 karakter.');
            redirectBack();
        }
        
        $hash = Database::fetch("SELECT password FROM users WHERE id = ?", [$user['id']]);
        $hash = $hash['password'] ?? null;
        
        if (!password_verify($old_pass, $hash)) {
            setFlash('danger', 'Password lama tidak sesuai.');
            redirectBack();
        }
        
        $newHash = password_hash($new_pass, PASSWORD_DEFAULT);
        Database::update("UPDATE users SET password = ? WHERE id = ?", [$newHash, $user['id']]);
        
        setFlash('success', 'Password berhasil diubah.');
        redirectBack();
    }
}
