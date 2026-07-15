<?php
/**
 * API: Upload Content Image for Block Editor
 * POST /public/api/upload_content_image.php
 * 
 * Receives an image file from the block editor and saves it 
 * to uploads/module_content/. Returns JSON with the URL.
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/TeacherMiddleware.php';

header('Content-Type: application/json');

// Only teachers can upload
if (!isLoggedIn() || !isTeacher()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    $errorMsg = 'No file uploaded';
    if (isset($_FILES['image'])) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'File terlalu besar (melebihi batas server)',
            UPLOAD_ERR_FORM_SIZE  => 'File terlalu besar (melebihi batas form)',
            UPLOAD_ERR_PARTIAL    => 'File hanya terupload sebagian',
            UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih',
            UPLOAD_ERR_NO_TMP_DIR => 'Direktori temporary tidak ditemukan',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
        ];
        $code = $_FILES['image']['error'];
        $errorMsg = isset($uploadErrors[$code]) ? $uploadErrors[$code] : 'Upload error code: ' . $code;
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $errorMsg]);
    exit;
}

$file = $_FILES['image'];

// Validate MIME type
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Tipe file tidak didukung. Gunakan JPG, PNG, GIF, atau WEBP.']);
    exit;
}

// Validate file size (max 10MB)
$maxSize = 10 * 1024 * 1024;
if ($file['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Ukuran file terlalu besar. Maksimal 10MB.']);
    exit;
}

// Ensure upload directory exists
$uploadDir = UPLOAD_PATH . '/module_content';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$ext = strtolower($ext);
if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
    $ext = 'jpg'; // fallback
}
$filename = 'img_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$destination = $uploadDir . '/' . $filename;

if (move_uploaded_file($file['tmp_name'], $destination)) {
    $url = UPLOAD_URL . '/module_content/' . $filename;
    echo json_encode([
        'success' => true,
        'url' => $url,
        'filename' => $filename
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Gagal menyimpan file.']);
}
