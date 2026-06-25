<?php
/**
 * Modules List Page
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/Module.php';

AuthMiddleware::check();
$user = currentUser();

// Handle search and filtering
$keyword = $_GET['q'] ?? '';
$category = $_GET['category'] ?? '';

// Get data based on role
if ($user['role'] === 'student') {
    // Students only see published
    if ($keyword) {
        $modules = Module::search($keyword);
    } else {
        $modules = Module::all(true);
    }
} else if ($user['role'] === 'teacher') {
    // Teachers see their own
    $modules = Module::byTeacher($user['id']);
} else {
    // Admins see all
    $modules = Module::all(false);
}

// Filter by category if set
if ($category) {
    $modules = array_filter($modules, function($m) use ($category) {
        return strtolower($m['category']) === strtolower($category);
    });
}

$categories = Module::getCategories();

$pageTitle = 'Materi Pembelajaran';

ob_start();
?>

<div class="flex-between mb-4 flex-wrap" style="gap: 16px;">
    <div>
        <h2 style="margin: 0;">Modul Pembelajaran</h2>
        <p class="text-muted m-0">Eksplorasi materi tata busana dari dasar hingga mahir.</p>
    </div>
    
    <?php if ($user['role'] === 'teacher' || $user['role'] === 'admin'): ?>
        <a href="<?= APP_URL ?>/public/modules/create.php" class="btn btn-primary">
            <i class='bx bx-plus-circle'></i> Tambah Modul
        </a>
    <?php endif; ?>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body p-3">
        <form action="" method="GET" class="flex" style="gap: 16px; flex-wrap: wrap; align-items: center;">
            <div style="flex: 1; min-width: 200px; position: relative;">
                <i class='bx bx-search' style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 20px;"></i>
                <input type="text" name="q" class="form-control" placeholder="Cari modul..." value="<?= htmlspecialchars($keyword) ?>" style="padding-left: 40px; margin: 0;">
            </div>
            
            <div style="min-width: 200px;">
                <select name="category" class="form-control" style="margin: 0;" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= htmlspecialchars($c['category']) ?>" <?= $category === $c['category'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucfirst($c['category'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <?php if($keyword || $category): ?>
                <a href="<?= APP_URL ?>/public/modules/list.php" class="btn btn-ghost">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Modules Grid -->
<?php if (empty($modules)): ?>
    <div class="empty-state card">
        <i class='bx bx-book-open empty-icon'></i>
        <h3>Modul Tidak Ditemukan</h3>
        <p>Belum ada modul yang tersedia atau sesuai dengan pencarian Anda.</p>
        <?php if ($user['role'] === 'teacher' || $user['role'] === 'admin'): ?>
            <a href="<?= APP_URL ?>/public/modules/create.php" class="btn btn-primary mt-2">Buat Modul Pertama</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="grid grid-3">
        <?php foreach ($modules as $m): ?>
            <div class="card" style="display: flex; flex-direction: column; height: 100%;">
                <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $m['id'] ?>" style="display: block; height: 180px; position: relative; background: var(--gray-100); text-decoration: none;">
                    <img src="<?= thumbnailUrl($m['thumbnail']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                    
                    <div style="position: absolute; top: 12px; left: 12px; display: flex; gap: 8px;">
                        <span class="badge badge-primary" style="backdrop-filter: blur(4px); background: rgba(255,255,255,0.9);">
                            <?= htmlspecialchars(ucfirst($m['category'] ?? 'Umum')) ?>
                        </span>
                        <?php if ($user['role'] !== 'student' && !$m['is_published']): ?>
                            <span class="badge badge-warning" style="backdrop-filter: blur(4px); background: rgba(255,243,205,0.9);">Draft</span>
                        <?php endif; ?>
                    </div>
                </a>
                
                <div class="card-body" style="flex: 1; display: flex; flex-direction: column;">
                    <h3 style="font-size: 18px; margin-bottom: 8px; line-height: 1.4;">
                        <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $m['id'] ?>">
                            <?= htmlspecialchars($m['title']) ?>
                        </a>
                    </h3>
                    
                    <p class="text-muted text-sm" style="flex: 1;">
                        <?= htmlspecialchars(truncate($m['description'], 100)) ?>
                    </p>
                    
                    <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span class="<?= difficultyLabel($m['difficulty'])['class'] ?> badge" style="padding: 2px 8px; font-size: 10px;">
                                <?= difficultyLabel($m['difficulty'])['text'] ?>
                            </span>
                        </div>
                        <div class="text-xs text-muted" style="display: flex; align-items: center; gap: 4px;">
                            <i class='bx bx-show'></i> <?= number_format($m['view_count']) ?>
                        </div>
                    </div>
                </div>
                
                <?php if ($user['role'] === 'teacher' || $user['role'] === 'admin'): ?>
                <div class="card-footer" style="padding: 12px 16px; display: flex; justify-content: space-between;">
                    <a href="<?= APP_URL ?>/public/modules/edit.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline text-primary">
                        <i class='bx bx-edit'></i> Edit
                    </a>
                    
                    <form action="<?= APP_URL ?>/public/modules/delete.php" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus modul ini?');" style="margin: 0;">
                        <input type="hidden" name="id" value="<?= $m['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-ghost text-danger">
                            <i class='bx bx-trash'></i>
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
