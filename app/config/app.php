<?php
/**
 * Application Configuration
 * Garment Nazuli - Media Pembelajaran Tata Busana
 */

// Start session if not already started and NO_SESSION not defined
if (session_status() === PHP_SESSION_NONE && !defined('NO_SESSION')) {
    session_start();
}

// Load .env
function loadEnvFile() {
    $envFile = dirname(dirname(__DIR__)) . '/.env';
    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || $line[0] === '#') continue;
            if (strpos($line, '=') === false) continue;
            
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            if (preg_match('/^"(.*)"$/', $value, $m)) $value = $m[1];
            if (preg_match("/^'(.*)'$/", $value, $m)) $value = $m[1];
            
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}
loadEnvFile();

function env($key, $default = null) {
    $value = getenv($key);
    if ($value === false) {
        return isset($_ENV[$key]) ? $_ENV[$key] : $default;
    }
    return $value;
}

// ============================================
// Application Constants
// ============================================
$defaultAppUrl = 'http://localhost:8000';
if (isset($_SERVER['HTTP_HOST'])) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';

    // Auto-detect subfolder menggunakan SCRIPT_NAME (URL path, bukan filesystem).
    // Cara ini bekerja lintas OS dan tidak bergantung pada case huruf drive Windows.
    // Contoh: SCRIPT_NAME = /MediaBaru_Fixed/public/login.php
    //         → subfolder  = /MediaBaru_Fixed
    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
    $scriptName = str_replace('\\', '/', $scriptName);

    // Potong semua segmen path mulai dari folder bawaan project
    // (/public, /app, /assets, /templates, /database)
    $subFolder = '';
    if (preg_match('#^(.*?)(?=/public/|/app/|/assets/|/templates/|/database/)#', $scriptName, $m)) {
        $subFolder = $m[1];
    } elseif (preg_match('#^(.*)/[^/]+\.php$#', $scriptName, $m)) {
        // Fallback: SCRIPT_NAME di root project (misal /MediaBaru_Fixed/index.php)
        $subFolder = $m[1];
    }

    $defaultAppUrl = $scheme . $_SERVER['HTTP_HOST'] . $subFolder;
}
define('APP_NAME', env('APP_NAME', 'Garment Nazuli'));
define('APP_URL', env('APP_URL', $defaultAppUrl));
define('APP_ENV', env('APP_ENV', 'development'));
define('APP_DEBUG', env('APP_DEBUG', 'true') === 'true');

// Base path
define('BASE_PATH', dirname(dirname(__DIR__)));
define('APP_PATH', BASE_PATH . '/app');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('TEMPLATE_PATH', BASE_PATH . '/templates');
define('ASSET_PATH', BASE_PATH . '/assets');

// URL helpers  
define('ASSET_URL', APP_URL . '/assets');
define('UPLOAD_URL', APP_URL . '/uploads');

// ============================================
// Upload Configuration
// ============================================
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_DOC_TYPES', ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);

// ============================================
// Pagination
// ============================================
define('ITEMS_PER_PAGE', 12);

// ============================================
// Role Constants
// ============================================
define('ROLE_TEACHER', 'teacher');
define('ROLE_STUDENT', 'student');
define('TEACHER_EMAIL_DOMAIN', '@gurugarmentnazuli.com');

// ============================================
// Include required files
// ============================================
require_once APP_PATH . '/config/database.php';

// ============================================
// Helper Functions
// ============================================

/**
 * Redirect to URL
 */
function redirect($path) {
    header("Location: " . APP_URL . $path);
    exit;
}

/**
 * Redirect back
 */
function redirectBack() {
    $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : APP_URL;
    header("Location: " . $referer);
    exit;
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user data
 */
function currentUser() {
    if (!isLoggedIn()) return null;
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

/**
 * Check user role
 */
function hasRole($role) {
    $user = currentUser();
    if (!$user) return false;
    if (is_array($role)) {
        return in_array($user['role'], $role);
    }
    return $user['role'] === $role;
}

/**
 * Check if current user is teacher (teacher = admin, has full access)
 */
function isAdmin() {
    return isTeacher();
}

/**
 * Check if current user is teacher
 */
function isTeacher() {
    return hasRole(ROLE_TEACHER);
}

/**
 * Check if current user is student
 */
function isStudent() {
    return hasRole(ROLE_STUDENT);
}

/**
 * Sanitize input
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF token
 */
function csrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrf($token) {
    // For development, allow empty token if APP_DEBUG is true
    if (APP_DEBUG && empty($token)) {
        return true;
    }
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * CSRF input field
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

/**
 * Format date to Indonesian
 */
function formatDate($date, $format = 'long') {
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    
    $timestamp = strtotime($date);
    
    switch ($format) {
        case 'long':
            return date('d', $timestamp) . ' ' . $months[date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp);
        case 'full':
            return $days[date('w', $timestamp)] . ', ' . date('d', $timestamp) . ' ' . $months[date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp);
        case 'datetime':
            return date('d', $timestamp) . ' ' . $months[date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp) . ' ' . date('H:i', $timestamp);
        case 'short':
            return date('d/m/Y', $timestamp);
        default:
            return date($format, $timestamp);
    }
}

/**
 * Time ago helper
 */
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    if ($diff->y > 0) return $diff->y . ' tahun lalu';
    if ($diff->m > 0) return $diff->m . ' bulan lalu';
    if ($diff->d > 0) return $diff->d . ' hari lalu';
    if ($diff->h > 0) return $diff->h . ' jam lalu';
    if ($diff->i > 0) return $diff->i . ' menit lalu';
    return 'Baru saja';
}

/**
 * Create slug from string
 */
function createSlug($string) {
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

/**
 * Get user avatar URL
 */
function avatarUrl($photo = null) {
    if ($photo) {
        $candidatePaths = [
            [UPLOAD_PATH . '/profile/' . $photo, UPLOAD_URL . '/profile/' . $photo],
            [UPLOAD_PATH . '/avatars/' . $photo, UPLOAD_URL . '/avatars/' . $photo],
        ];
        foreach ($candidatePaths as [$path, $url]) {
            if (file_exists($path)) {
                return $url;
            }
        }
    }
    return ASSET_URL . '/images/default-avatar.png';
}

/**
 * Get module thumbnail URL
 */
function thumbnailUrl($thumbnail = null) {
    if ($thumbnail && file_exists(UPLOAD_PATH . '/modules/' . $thumbnail)) {
        return UPLOAD_URL . '/modules/' . $thumbnail;
    }
    return ASSET_URL . '/images/default-module.png';
}

/**
 * Extract YouTube video ID
 */
function getYoutubeId($url) {
    $pattern = '/(?:youtube\.com\/(?:watch\?v=|embed\/|v\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/';
    if (preg_match($pattern, $url, $matches)) {
        return $matches[1];
    }
    return null;
}

/**
 * Get YouTube embed URL
 */
function getYoutubeEmbed($url) {
    $id = getYoutubeId($url);
    if ($id) {
        return "https://www.youtube.com/embed/{$id}";
    }
    return $url;
}

/**
 * Truncate text
 */
function truncate($text, $length = 150) {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' bytes';
}

/**
 * Get difficulty label
 */
function difficultyLabel($level) {
    $labels = [
        'beginner' => ['text' => 'Pemula', 'class' => 'badge-success'],
        'intermediate' => ['text' => 'Menengah', 'class' => 'badge-warning'],
        'advanced' => ['text' => 'Lanjutan', 'class' => 'badge-danger']
    ];
    return isset($labels[$level]) ? $labels[$level] : ['text' => $level, 'class' => 'badge-secondary'];
}

/**
 * Get role label
 */
function roleLabel($role) {
    $labels = [
        'teacher' => 'Guru',
        'student' => 'Siswa'
    ];
    return isset($labels[$role]) ? $labels[$role] : $role;
}

// ============================================
// Error handling
// ============================================
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');
