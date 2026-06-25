<?php
/**
 * Edit Profile
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/controllers/UserController.php';

AuthMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'password') {
        UserController::updatePassword();
    } else {
        UserController::updateProfile();
    }
}

$user = currentUser();
$pageTitle = 'Profil Saya';

ob_start();
?>

<div class="mb-4">
    <h2>Pengaturan Profil</h2>
    <p class="text-muted m-0">Kelola informasi pribadi dan keamanan akun Anda.</p>
</div>

<div class="grid" style="grid-template-columns: 1fr 2fr; gap: 24px;">
    <!-- Profile Info -->
    <div class="flex-col gap-4">
        <div class="card text-center">
            <div class="card-body">
                <img src="<?= avatarUrl($user['photo'] ?? null) ?>" alt="Avatar" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; margin: 0 auto 16px; border: 4px solid var(--primary-100);">
                
                <h3 style="margin-bottom: 4px;"><?= htmlspecialchars($user['name']) ?></h3>
                <p class="text-muted text-sm mb-3"><?= htmlspecialchars($user['email']) ?></p>
                <div class="badge badge-primary"><?= roleLabel($user['role']) ?></div>
            </div>
        </div>
        
        <?php if ($user['role'] === 'student'): ?>
            <?php 
            require_once APP_PATH . '/models/User.php';
            $streak = User::getStreak($user['id']);
            ?>
            <div class="card" style="background: var(--gradient-primary); color: white;">
                <div class="card-body flex-between">
                    <div>
                        <div class="text-sm" style="color: rgba(255,255,255,0.8);">Streak Saat Ini</div>
                        <div style="font-size: 24px; font-weight: 700;"><?= $streak['streak_count'] ?? 0 ?> Hari</div>
                    </div>
                    <i class='bx bxs-flame' style="font-size: 40px; color: #F59E0B;"></i>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Forms -->
    <div class="flex-col gap-4">
        <div class="card">
            <div class="card-header">
                <h3>Informasi Pribadi</h3>
            </div>
            <div class="card-body">
                <form action="" method="POST" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="profile">
                    
                    <div class="form-group">
                        <label for="photo" class="form-label">Ganti Foto Profil</label>
                        <input type="file" id="photo" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp" style="padding: 8px;">
                        <div class="form-text">Format JPG/PNG. Maks 2MB.</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="name" class="form-label">Nama Lengkap</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Alamat Email</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Simpan Profil</button>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3>Ubah Password</h3>
            </div>
            <div class="card-body">
                <form action="" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="password">
                    
                    <div class="form-group">
                        <label for="old_password" class="form-label">Password Lama</label>
                        <input type="password" id="old_password" name="old_password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password" class="form-label">Password Baru</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6">
                    </div>
                    
                    <button type="submit" class="btn btn-secondary">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
