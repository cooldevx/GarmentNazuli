<?php
/**
 * VideoController
 */
require_once dirname(__DIR__) . '/config/app.php';
require_once APP_PATH . '/models/VideoTutorial.php';
require_once APP_PATH . '/models/LearningHistory.php';

class VideoController {

    /**
     * Create new video
     */
    public static function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $title = sanitize($_POST['title'] ?? '');
        $video_type = sanitize($_POST['video_type'] ?? 'youtube');
        $video_url = sanitize($_POST['video_url'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $duration = sanitize($_POST['duration'] ?? '');
        $module_id = !empty($_POST['module_id']) ? intval($_POST['module_id']) : null;
        
        $csrf = $_POST['csrf_token'] ?? '';
        
        // Debug: Check session and token
        if (!verifyCsrf($csrf)) {
            // Regenerate token and try again, or show helpful error
            setFlash('danger', 'Token keamanan tidak valid. Silakan refresh halaman dan coba lagi.');
            redirectBack();
        }
        
        // Debug: Log values
        error_log('Title: ' . $title);
        error_log('Raw POST title: ' . ($_POST['title'] ?? 'NOT SET'));
        
        if (empty($title)) {
            setFlash('danger', 'Judul video harus diisi. (Debug: Judul="' . $title . '")');
            redirectBack();
        }
        
        $user = currentUser();
        $video_path = null;
        $thumbnail = null;

        // Handle thumbnail upload (for both types)
        if (isset($_FILES['thumbnail_file']) && $_FILES['thumbnail_file']['error'] === UPLOAD_ERR_OK) {
            $thumb_file = $_FILES['thumbnail_file'];
            $allowed_img_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $thumb_ext = strtolower(pathinfo($thumb_file['name'], PATHINFO_EXTENSION));
            $thumb_mime = mime_content_type($thumb_file['tmp_name']);
            
            if (in_array($thumb_mime, $allowed_img_types) || in_array($thumb_ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                // Max 5MB
                if ($thumb_file['size'] <= 5 * 1024 * 1024) {
                    $thumb_filename = 'thumb_' . uniqid() . '_' . time() . '.' . $thumb_ext;
                    $thumb_dir = UPLOAD_PATH . '/videos';
                    
                    if (move_uploaded_file($thumb_file['tmp_name'], $thumb_dir . '/' . $thumb_filename)) {
                        $thumbnail = APP_URL . '/uploads/videos/' . $thumb_filename;
                    }
                }
            }
        }

        // Handle video based on type
        if ($video_type === 'upload') {
            // Handle file upload
            if (!isset($_FILES['video_file']) || $_FILES['video_file']['error'] !== UPLOAD_ERR_OK) {
                setFlash('danger', 'Pilih file video yang akan diunggah.');
                redirectBack();
            }
            
            $file = $_FILES['video_file'];
            $allowed_types = ['video/mp4', 'video/webm', 'video/ogg'];
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $file_mime = mime_content_type($file['tmp_name']);
            
            if (!in_array($file_mime, $allowed_types) && !in_array($file_ext, ['mp4', 'webm', 'ogg'])) {
                setFlash('danger', 'Format file tidak didukung. Gunakan MP4, WebM, atau OGG.');
                redirectBack();
            }
            
            // Max file size 100MB
            if ($file['size'] > 100 * 1024 * 1024) {
                setFlash('danger', 'Ukuran file terlalu besar. Maksimal 100MB.');
                redirectBack();
            }
            
            // Generate unique filename
            $filename = 'video_' . uniqid() . '_' . time() . '.' . $file_ext;
            $upload_dir = UPLOAD_PATH . '/videos/';
            
            if (!move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                setFlash('danger', 'Gagal mengunggah file video.');
                redirectBack();
            }
            
            $video_url = APP_URL . '/uploads/videos/' . $filename;
            $video_type = 'direct';
        } else {
            // Handle YouTube/Vimeo link
            if (empty($video_url)) {
                setFlash('danger', 'URL video harus diisi.');
                redirectBack();
            }
            
            // Extract YouTube ID for thumbnail (only if no custom thumbnail uploaded)
            if (empty($thumbnail) && $video_type === 'youtube') {
                preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $video_url, $match);
                if (isset($match[1])) {
                    $thumbnail = 'https://img.youtube.com/vi/' . $match[1] . '/maxresdefault.jpg';
                }
            }
        }
        
        VideoTutorial::create([
            'teacher_id' => $user['id'],
            'module_id' => $module_id,
            'title' => $title,
            'video_url' => $video_url,
            'video_type' => $video_type,
            'description' => $description,
            'duration' => $duration,
            'thumbnail' => $thumbnail
        ]);
        
        setFlash('success', 'Video tutorial berhasil ditambahkan.');
        redirect('/public/videos/manage.php');
    }
    
    /**
     * Update video
     */
    public static function update($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $video = VideoTutorial::find($id);
        if (!$video) {
            setFlash('danger', 'Video tidak ditemukan.');
            redirect('/public/videos/manage.php');
        }
        
        $user = currentUser();
        if ($user['role'] !== 'admin' && $video['teacher_id'] !== $user['id']) {
            setFlash('danger', 'Anda tidak memiliki akses.');
            redirect('/public/videos/manage.php');
        }
        
        $title = sanitize($_POST['title'] ?? '');
        $video_type = sanitize($_POST['video_type'] ?? $video['video_type']);
        $video_url = sanitize($_POST['video_url'] ?? $video['video_url']);
        $description = sanitize($_POST['description'] ?? '');
        $duration = sanitize($_POST['duration'] ?? '');
        $module_id = !empty($_POST['module_id']) ? intval($_POST['module_id']) : null;
        
        $thumbnail = $video['thumbnail'];
        $new_video_url = $video_url;

        // Handle thumbnail upload (update or replace)
        if (isset($_FILES['thumbnail_file']) && $_FILES['thumbnail_file']['error'] === UPLOAD_ERR_OK) {
            $thumb_file = $_FILES['thumbnail_file'];
            $allowed_img_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $thumb_ext = strtolower(pathinfo($thumb_file['name'], PATHINFO_EXTENSION));
            $thumb_mime = mime_content_type($thumb_file['tmp_name']);
            
            if (in_array($thumb_mime, $allowed_img_types) || in_array($thumb_ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                // Max 5MB
                if ($thumb_file['size'] <= 5 * 1024 * 1024) {
                    $thumb_filename = 'thumb_' . uniqid() . '_' . time() . '.' . $thumb_ext;
                    $thumb_dir = UPLOAD_PATH . '/videos';
                    
                    if (move_uploaded_file($thumb_file['tmp_name'], $thumb_dir . '/' . $thumb_filename)) {
                        // Delete old thumbnail if it was uploaded
                        if ($thumbnail && strpos($thumbnail, '/uploads/videos/') !== false) {
                            $old_thumb = basename(parse_url($thumbnail, PHP_URL_PATH));
                            $old_thumb_path = UPLOAD_PATH . '/videos/' . $old_thumb;
                            if (file_exists($old_thumb_path)) {
                                unlink($old_thumb_path);
                            }
                        }
                        
                        $thumbnail = APP_URL . '/uploads/videos/' . $thumb_filename;
                    }
                }
            }
        }

        // Handle video based on type
        if ($video_type === 'upload') {
            // Handle file upload if new file provided
            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['video_file'];
                $allowed_types = ['video/mp4', 'video/webm', 'video/ogg'];
                $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $file_mime = mime_content_type($file['tmp_name']);
                
                if (!in_array($file_mime, $allowed_types) && !in_array($file_ext, ['mp4', 'webm', 'ogg'])) {
                    setFlash('danger', 'Format file tidak didukung. Gunakan MP4, WebM, atau OGG.');
                    redirectBack();
                }
                
                // Max file size 100MB
                if ($file['size'] > 100 * 1024 * 1024) {
                    setFlash('danger', 'Ukuran file terlalu besar. Maksimal 100MB.');
                    redirectBack();
                }
                
                // Generate unique filename
                $filename = 'video_' . uniqid() . '_' . time() . '.' . $file_ext;
                $upload_dir = UPLOAD_PATH . '/videos/';
                
                if (!move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    setFlash('danger', 'Gagal mengunggah file video.');
                    redirectBack();
                }
                
                $new_video_url = APP_URL . '/uploads/videos/' . $filename;
                $video_type = 'direct';
                
                // Delete old file if it was an uploaded file
                if ($video['video_type'] === 'direct' && strpos($video['video_url'], '/uploads/videos/') !== false) {
                    $old_filename = basename(parse_url($video['video_url'], PHP_URL_PATH));
                    $old_path = UPLOAD_PATH . '/videos/' . $old_filename;
                    if (file_exists($old_path)) {
                        unlink($old_path);
                    }
                }
            }
        } else {
            // Handle YouTube/Vimeo link
            if ($video_url !== $video['video_url'] && empty($thumbnail)) {
                // Extract YouTube ID for thumbnail if URL changed AND no custom thumbnail uploaded
                if ($video_type === 'youtube') {
                    preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $video_url, $match);
                    if (isset($match[1])) {
                        $thumbnail = 'https://img.youtube.com/vi/' . $match[1] . '/maxresdefault.jpg';
                    } else {
                        $thumbnail = $video['thumbnail']; // Keep existing if new URL has no thumbnail
                    }
                } else {
                    $thumbnail = $video['thumbnail']; // Keep existing
                }
            }
        }
        
        VideoTutorial::update($id, [
            'module_id' => $module_id,
            'title' => $title,
            'video_url' => $new_video_url,
            'video_type' => $video_type,
            'description' => $description,
            'duration' => $duration,
            'thumbnail' => $thumbnail
        ]);
        
        setFlash('success', 'Video berhasil diperbarui.');
        redirect('/public/videos/manage.php');
    }
    
    /**
     * Delete video
     */
    public static function delete($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $video = VideoTutorial::find($id);
        if (!$video) {
            setFlash('danger', 'Video tidak ditemukan.');
            redirectBack();
        }
        
        $user = currentUser();
        if ($user['role'] !== 'admin' && $video['teacher_id'] !== $user['id']) {
            setFlash('danger', 'Anda tidak memiliki akses.');
            redirectBack();
        }
        
        // Delete uploaded video file if exists
        if ($video['video_type'] === 'direct' && strpos($video['video_url'], '/uploads/videos/') !== false) {
            $filename = basename(parse_url($video['video_url'], PHP_URL_PATH));
            $file_path = UPLOAD_PATH . '/videos/' . $filename;
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        // Delete uploaded thumbnail file if exists
        if ($video['thumbnail'] && strpos($video['thumbnail'], '/uploads/videos/') !== false) {
            $thumb_filename = basename(parse_url($video['thumbnail'], PHP_URL_PATH));
            $thumb_path = UPLOAD_PATH . '/videos/' . $thumb_filename;
            if (file_exists($thumb_path)) {
                unlink($thumb_path);
            }
        }
        
        VideoTutorial::delete($id);
        
        setFlash('success', 'Video berhasil dihapus.');
        redirect('/public/videos/manage.php');
    }
}
