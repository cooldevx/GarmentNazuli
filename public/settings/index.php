<?php
/**
 * App Settings (Admin Only)
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AdminMiddleware.php';
require_once APP_PATH . '/controllers/SettingsController.php';
require_once APP_PATH . '/models/Setting.php';

AdminMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    SettingsController::update();
}

$pageTitle = 'Pengaturan Aplikasi';
ob_start();
?>

<div class="mb-4">
    <h2>Pengaturan Sistem Garment Nazuli</h2>
    <p class="text-muted m-0">Kelola konfigurasi dasar aplikasi (Hanya Admin).</p>
</div>

<div class="card" style="max-width: 800px;">
    <div class="card-body">
        <form action="" method="POST">
            <?= csrfField() ?>
            
            <div class="form-group">
                <label for="app_name" class="form-label">Nama Aplikasi</label>
                <input type="text" id="app_name" name="app_name" class="form-control" value="<?= htmlspecialchars(Setting::get('app_name', null, 'Garment Nazuli') ?? '') ?>" required>
            </div>
            
            <div class="form-group">
                <label for="app_description" class="form-label">Deskripsi Singkat</label>
                <textarea id="app_description" name="app_description" class="form-control" rows="3"><?= htmlspecialchars(Setting::get('app_description', null, 'Aplikasi pembelajaran pembuatan tata busana digital.') ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="contact_email" class="form-label">Email Kontak Admin</label>
                <input type="email" id="contact_email" name="contact_email" class="form-control" value="<?= htmlspecialchars(Setting::get('contact_email', null, 'admin@garmentnazuli.com') ?? '') ?>" required>
            </div>
            
            <hr class="my-4" style="border-color: var(--border-light);">
            
            <h4 class="mb-3">Fitur Sistem</h4>
            
            <div class="form-group form-check" style="margin-bottom: 12px;">
                <input type="checkbox" id="enable_registration" name="enable_registration" value="1" <?= Setting::get('enable_registration', null, '1') === '1' ? 'checked' : '' ?>>
                <label for="enable_registration">Buka Pendaftaran Siswa Baru</label>
            </div>
            
            <div class="form-group form-check" style="margin-bottom: 24px;">
                <input type="checkbox" id="ai_chatbot_enabled" name="ai_chatbot_enabled" value="1" <?= Setting::get('ai_chatbot_enabled', null, '1') === '1' ? 'checked' : '' ?>>
                <label for="ai_chatbot_enabled">Aktifkan Asisten AI (Chatbot)</label>
            </div>
            
            <button type="submit" class="btn btn-primary"><i class='bx bx-save'></i> Simpan Pengaturan</button>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
