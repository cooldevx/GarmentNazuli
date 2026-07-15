<?php
/**
 * Register Page
 */
require_once dirname(__DIR__) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/controllers/AuthController.php';

// If already logged in, redirect to dashboard
AuthMiddleware::guest();

// Handle register POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthController::register();
}

$pageTitle = 'Daftar';
$pageSubtitle = 'Buat akun baru sebagai siswa';

ob_start();
?>

<form action="<?= APP_URL ?>/public/register.php" method="POST" autocomplete="off">
    <?= csrfField() ?>
    
    <div class="form-group">
        <label for="name" class="form-label">Nama Lengkap</label>
        <div style="position: relative;">
            <i class='bx bx-user' style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px;"></i>
            <input type="text" id="name" name="name" class="form-control" placeholder="Masukkan nama lengkap" required style="padding-left: 44px;" value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>" autocomplete="off">
        </div>
    </div>
    
    <div class="form-group">
        <label for="email" class="form-label">Email</label>
        <div style="position: relative;">
            <i class='bx bx-envelope' style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px;"></i>
            <input type="email" id="email" name="email" class="form-control" placeholder="Masukkan email aktif" required style="padding-left: 44px;" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" autocomplete="off">
        </div>
    </div>
    
    <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <div style="position: relative;">
            <i class='bx bx-lock-alt' style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px;"></i>
            <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6" style="padding-left: 44px;" autocomplete="new-password">
            <i class='bx bx-hide toggle-password' data-target="password" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px; cursor: pointer;"></i>
        </div>
    </div>
    
    <div class="form-group">
        <label for="confirm_password" class="form-label">Konfirmasi Password</label>
        <div style="position: relative;">
            <i class='bx bx-lock-alt' style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px;"></i>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Ketik ulang password" required minlength="6" style="padding-left: 44px;" autocomplete="new-password">
            <i class='bx bx-hide toggle-password' data-target="confirm_password" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px; cursor: pointer;"></i>
        </div>
    </div>
    
    <button type="submit" class="btn btn-primary btn-block btn-lg mt-4">
        Daftar Sekarang <i class='bx bx-user-plus text-lg'></i>
    </button>
    
    <p class="text-center mt-4 text-sm">
        Sudah punya akun? <a href="<?= APP_URL ?>/public/login.php" class="font-bold">Masuk di sini</a>
    </p>
</form>

<script>
    document.querySelectorAll('.toggle-password').forEach(icon => {
        icon.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const passwordInput = document.getElementById(targetId);
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                this.classList.remove('bx-hide');
                this.classList.add('bx-show');
            } else {
                passwordInput.type = 'password';
                this.classList.remove('bx-show');
                this.classList.add('bx-hide');
            }
        });
    });
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/app.php';
?>
