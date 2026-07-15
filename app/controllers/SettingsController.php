<?php
/**
 * SettingsController
 */
require_once dirname(__DIR__) . '/config/app.php';
require_once APP_PATH . '/models/Setting.php';

class SettingsController {

    /**
     * Update application settings (Admin only)
     */
    public static function update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $user = currentUser();
        if ($user['role'] !== 'teacher') {
            setFlash('danger', 'Hanya guru yang dapat mengubah pengaturan.');
            redirectBack();
        }
        
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verifyCsrf($csrf)) {
            setFlash('danger', 'Token keamanan tidak valid.');
            redirectBack();
        }
        
        $settingsToUpdate = [
            'app_name' => sanitize($_POST['app_name'] ?? 'Garment Nazuli'),
            'app_description' => sanitize($_POST['app_description'] ?? ''),
            'contact_email' => sanitize($_POST['contact_email'] ?? ''),
            'enable_registration' => isset($_POST['enable_registration']) ? '1' : '0',
            'ai_chatbot_enabled' => isset($_POST['ai_chatbot_enabled']) ? '1' : '0'
        ];
        
        foreach ($settingsToUpdate as $key => $value) {
            Setting::set($key, $value);
        }
        
        setFlash('success', 'Pengaturan aplikasi berhasil disimpan.');
        redirectBack();
    }
}
