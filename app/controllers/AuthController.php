<?php
/**
 * AuthController
 * Handles login, register, and logout
 */

require_once dirname(__DIR__) . '/config/app.php';

class AuthController {

    /**
     * Handle login
     */
    public static function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $csrf = $_POST['csrf_token'] ?? '';

        // Validate CSRF
        if (!verifyCsrf($csrf)) {
            setFlash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
            redirect('/public/login.php');
        }

        // Validate input
        if (empty($email) || empty($password)) {
            setFlash('danger', 'Email dan password harus diisi.');
            redirect('/public/login.php');
        }

        // Find user
        $user = Database::fetch("SELECT * FROM users WHERE email = ? AND is_active = 1", [$email]);

        if (!$user || !password_verify($password, $user['password'])) {
            setFlash('danger', 'Email atau password salah.');
            redirect('/public/login.php');
        }

        // Update last login
        Database::update("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);

        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = $user;

        // Log learning history
        Database::insert(
            "INSERT INTO learning_history (user_id, action_type, page_url) VALUES (?, 'login', '/login')",
            [$user['id']]
        );

        // Update streak
        self::updateStreak($user['id']);

        // Regenerate session ID
        session_regenerate_id(true);

        setFlash('success', 'Selamat datang, ' . $user['name'] . '!');

        // Redirect by role
        switch ($user['role']) {
            case 'teacher':
                redirect('/public/dashboard/teacher.php');
                break;
            default:
                redirect('/public/dashboard/student.php');
                break;
        }
    }

    /**
     * Handle registration
     */
    public static function register() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $csrf = $_POST['csrf_token'] ?? '';

        // Validate CSRF
        if (!verifyCsrf($csrf)) {
            setFlash('danger', 'Token keamanan tidak valid.');
            redirect('/public/register.php');
        }

        // Validate
        $errors = [];
        if (empty($name)) $errors[] = 'Nama harus diisi.';
        if (empty($email)) $errors[] = 'Email harus diisi.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
        if (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
        if ($password !== $confirmPassword) $errors[] = 'Konfirmasi password tidak cocok.';

        // Check email exists
        $existing = Database::fetch("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existing) $errors[] = 'Email sudah terdaftar.';

        if (!empty($errors)) {
            setFlash('danger', implode('<br>', $errors));
            redirect('/public/register.php');
        }

        // Determine role based on email domain
        $isTeacher = str_ends_with(strtolower($email), strtolower(TEACHER_EMAIL_DOMAIN));
        $role = $isTeacher ? 'teacher' : 'student';

        // Create user
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $userId = Database::insert(
            "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)",
            [$name, $email, $hashedPassword, $role]
        );

        // Create default settings for user
        Database::insert(
            "INSERT INTO settings (user_id, setting_key, setting_value) VALUES (?, 'theme', 'light')",
            [$userId]
        );
        Database::insert(
            "INSERT INTO settings (user_id, setting_key, setting_value) VALUES (?, 'notifications_enabled', '1')",
            [$userId]
        );

        setFlash('success', 'Registrasi berhasil! Silakan login.');
        redirect('/public/login.php');
    }

    /**
     * Handle logout
     */
    public static function logout() {
        if (isLoggedIn()) {
            // Log activity
            Database::insert(
                "INSERT INTO learning_history (user_id, action_type, page_url) VALUES (?, 'login', '/logout')",
                [$_SESSION['user_id']]
            );
        }

        session_unset();
        session_destroy();
        
        // Start new session for flash message
        session_start();
        setFlash('success', 'Anda telah berhasil keluar.');
        redirect('/public/login.php');
    }

    /**
     * Update login streak
     */
    public static function updateStreak($userId) {
        $user = Database::fetch("SELECT streak_count, last_streak_date, longest_streak FROM users WHERE id = ?", [$userId]);
        
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        if ($user['last_streak_date'] === $today) {
            // Already logged in today
            return;
        }
        
        if ($user['last_streak_date'] === $yesterday) {
            // Consecutive day
            $newStreak = $user['streak_count'] + 1;
        } else {
            // Streak broken
            $newStreak = 1;
        }
        
        $longestStreak = max($user['longest_streak'], $newStreak);
        
        Database::update(
            "UPDATE users SET streak_count = ?, last_streak_date = ?, longest_streak = ? WHERE id = ?",
            [$newStreak, $today, $longestStreak, $userId]
        );
    }
}
