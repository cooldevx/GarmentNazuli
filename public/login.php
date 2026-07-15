<?php
/**
 * Login Page
 */
require_once dirname(__DIR__) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/controllers/AuthController.php';

// If already logged in, redirect to dashboard
AuthMiddleware::guest();

// Handle login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthController::login();
}

$pageTitle = 'Login';
$pageSubtitle = 'Masuk ke akun Anda untuk mulai belajar';

ob_start();
?>

<form action="<?= APP_URL ?>/public/login.php" method="POST" autocomplete="off">
    <?= csrfField() ?>
    
    <div class="form-group">
        <label for="email" class="form-label">Email</label>
        <div style="position: relative;">
            <i class='bx bx-envelope' style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px;"></i>
            <input type="email" id="email" name="email" class="form-control" placeholder="Masukkan email Anda" required style="padding-left: 44px;" autocomplete="off">
        </div>
    </div>
    
    <div class="form-group">
        <div class="flex-between mb-1">
            <label for="password" class="form-label" style="margin: 0;">Password</label>
            <a href="#" class="text-sm font-medium">Lupa Password?</a>
        </div>
        <div style="position: relative;">
            <i class='bx bx-lock-alt' style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px;"></i>
            <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required style="padding-left: 44px;" autocomplete="new-password">
            <i class='bx bx-hide' id="toggle-password" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px; cursor: pointer;"></i>
        </div>
    </div>
    
    <div class="form-group form-check">
        <input type="checkbox" id="remember" name="remember">
        <label for="remember" style="font-size: 13px; color: var(--text-secondary);">Ingat Saya</label>
    </div>
    
    <button type="submit" class="btn btn-primary btn-block btn-lg mt-4">
        Masuk <i class='bx bx-right-arrow-alt text-lg'></i>
    </button>
    
    <p class="text-center mt-4 text-sm">
        Belum punya akun? <a href="<?= APP_URL ?>/public/register.php" class="font-bold">Daftar Sekarang</a>
    </p>
</form>

<script>
    document.getElementById('toggle-password').addEventListener('click', function() {
        const passwordInput = document.getElementById('password');
        const icon = this;
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('bx-hide');
            icon.classList.add('bx-show');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('bx-show');
            icon.classList.add('bx-hide');
        }
    });
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/app.php';
?>
