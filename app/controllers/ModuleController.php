<?php
/**
 * ModuleController
 */
require_once dirname(__DIR__) . '/config/app.php';
require_once APP_PATH . '/models/Module.php';
require_once APP_PATH . '/models/Notification.php';

class ModuleController {

    /**
     * Create new module
     */
    public static function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $title = sanitize($_POST['title'] ?? '');
        $category = sanitize($_POST['category'] ?? 'umum');
        $difficulty = sanitize($_POST['difficulty'] ?? 'beginner');
        $description = sanitize($_POST['description'] ?? '');
        $content = $_POST['content'] ?? ''; // Don't sanitize full HTML content, but should use HTML purifier in prod
        $is_published = isset($_POST['is_published']) ? 1 : 0;
        $csrf = $_POST['csrf_token'] ?? '';
        
        if (!verifyCsrf($csrf)) {
            setFlash('danger', 'Token keamanan tidak valid.');
            redirectBack();
        }
        
        if (empty($title)) {
            setFlash('danger', 'Judul modul harus diisi.');
            redirectBack();
        }
        
        $user = currentUser();
        $slug = createSlug($title) . '-' . time();
        
        // Handle Thumbnail Upload
        $thumbnail = null;
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $thumbnail = self::uploadFile($_FILES['thumbnail'], 'modules', ALLOWED_IMAGE_TYPES);
            if (!$thumbnail) {
                redirectBack(); // Flash message already set in uploadFile
            }
        }
        
        // Handle PDF Upload
        $filePath = null;
        if (isset($_FILES['file_pdf']) && $_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
            $filePath = self::uploadFile($_FILES['file_pdf'], 'pdf', ['application/pdf']);
            if (!$filePath) {
                redirectBack();
            }
        }
        
        // Save to DB
        $moduleId = Module::create([
            'title' => $title,
            'slug' => $slug,
            'category' => $category,
            'difficulty' => $difficulty,
            'description' => $description,
            'content' => $content,
            'thumbnail' => $thumbnail,
            'file_path' => $filePath,
            'teacher_id' => $user['id'],
            'is_published' => $is_published
        ]);
        
        if ($moduleId && $is_published) {
            // Broadcast notification to all students
            Notification::notifyNewModule($moduleId, $user['id']);
        }
        
        setFlash('success', 'Modul berhasil ditambahkan.');
        redirect('/public/modules/list.php');
    }
    
    /**
     * Update existing module
     */
    public static function update($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $module = Module::find($id);
        if (!$module) {
            setFlash('danger', 'Modul tidak ditemukan.');
            redirect('/public/modules/list.php');
        }
        
        // Check permission (Admin or owner)
        $user = currentUser();
        if ($user['role'] !== 'admin' && $module['teacher_id'] !== $user['id']) {
            setFlash('danger', 'Anda tidak memiliki akses untuk mengedit modul ini.');
            redirect('/public/modules/list.php');
        }
        
        $title = sanitize($_POST['title'] ?? '');
        $category = sanitize($_POST['category'] ?? 'umum');
        $difficulty = sanitize($_POST['difficulty'] ?? 'beginner');
        $description = sanitize($_POST['description'] ?? '');
        $content = $_POST['content'] ?? '';
        $is_published = isset($_POST['is_published']) ? 1 : 0;
        
        // Check if status changed from draft to published
        $justPublished = ($module['is_published'] == 0 && $is_published == 1);
        
        // Handle Thumbnail Upload
        $thumbnail = $module['thumbnail'];
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $newThumbnail = self::uploadFile($_FILES['thumbnail'], 'modules', ALLOWED_IMAGE_TYPES);
            if ($newThumbnail) {
                // Delete old
                if ($thumbnail && file_exists(UPLOAD_PATH . '/modules/' . $thumbnail)) {
                    unlink(UPLOAD_PATH . '/modules/' . $thumbnail);
                }
                $thumbnail = $newThumbnail;
            }
        }
        
        // Handle PDF Upload
        $filePath = $module['file_path'];
        if (isset($_FILES['file_pdf']) && $_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
            $newPdf = self::uploadFile($_FILES['file_pdf'], 'pdf', ['application/pdf']);
            if ($newPdf) {
                // Delete old
                if ($filePath && file_exists(UPLOAD_PATH . '/pdf/' . $filePath)) {
                    unlink(UPLOAD_PATH . '/pdf/' . $filePath);
                }
                $filePath = $newPdf;
            }
        }
        
        Module::update($id, [
            'title' => $title,
            'category' => $category,
            'difficulty' => $difficulty,
            'description' => $description,
            'content' => $content,
            'thumbnail' => $thumbnail,
            'file_path' => $filePath,
            'is_published' => $is_published
        ]);
        
        if ($justPublished) {
            Notification::notifyNewModule($id, $user['id']);
        }
        
        setFlash('success', 'Modul berhasil diperbarui.');
        redirect('/public/modules/detail.php?id=' . $id);
    }
    
    /**
     * Delete module
     */
    public static function delete($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $module = Module::find($id);
        if (!$module) {
            setFlash('danger', 'Modul tidak ditemukan.');
            redirectBack();
        }
        
        $user = currentUser();
        if ($user['role'] !== 'admin' && $module['teacher_id'] !== $user['id']) {
            setFlash('danger', 'Anda tidak memiliki akses.');
            redirectBack();
        }
        
        // Delete files
        if ($module['thumbnail'] && file_exists(UPLOAD_PATH . '/modules/' . $module['thumbnail'])) {
            unlink(UPLOAD_PATH . '/modules/' . $module['thumbnail']);
        }
        if ($module['file_path'] && file_exists(UPLOAD_PATH . '/pdf/' . $module['file_path'])) {
            unlink(UPLOAD_PATH . '/pdf/' . $module['file_path']);
        }
        
        Module::delete($id);
        
        setFlash('success', 'Modul berhasil dihapus.');
        redirect('/public/modules/list.php');
    }
    
    /**
     * Helper for file uploads
     */
    private static function uploadFile($file, $folder, $allowedTypes) {
        // Ensure directories exist
        if (!is_dir(UPLOAD_PATH . '/' . $folder)) {
            mkdir(UPLOAD_PATH . '/' . $folder, 0755, true);
        }
        
        if (!in_array($file['type'], $allowedTypes)) {
            setFlash('danger', 'Tipe file tidak didukung.');
            return false;
        }
        
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            setFlash('danger', 'Ukuran file terlalu besar (Max: ' . (MAX_UPLOAD_SIZE/1024/1024) . 'MB).');
            return false;
        }
        
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        $destination = UPLOAD_PATH . '/' . $folder . '/' . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return $filename;
        }
        
        setFlash('danger', 'Gagal mengupload file.');
        return false;
    }
}
