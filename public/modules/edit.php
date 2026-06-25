<?php
/**
 * Edit Module Form
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/TeacherMiddleware.php';
require_once APP_PATH . '/controllers/ModuleController.php';

TeacherMiddleware::check();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$module = Module::find($id);

if (!$module) {
    setFlash('danger', 'Modul tidak ditemukan.');
    redirect('/public/modules/list.php');
}

// Check permission
$user = currentUser();
if ($user['role'] !== 'admin' && $module['teacher_id'] !== $user['id']) {
    setFlash('danger', 'Anda tidak memiliki akses untuk mengedit modul ini.');
    redirect('/public/modules/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ModuleController::update($id);
}

$pageTitle = 'Edit Modul: ' . htmlspecialchars($module['title']);

$extraJs = '
<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
  tinymce.init({
    selector: "#content",
    height: 500,
    menubar: false,
    plugins: [
      "advlist", "autolink", "lists", "link", "image", "charmap", "preview",
      "anchor", "searchreplace", "visualblocks", "code", "fullscreen",
      "insertdatetime", "media", "table", "help", "wordcount"
    ],
    toolbar: "undo redo | blocks | " +
    "bold italic textcolor | alignleft aligncenter " +
    "alignright alignjustify | bullist numlist outdent indent | " +
    "removeformat | help",
    content_style: "body { font-family:Inter,sans-serif; font-size:16px }",
    skin: document.documentElement.getAttribute("data-theme") === "dark" ? "oxide-dark" : "oxide",
    content_css: document.documentElement.getAttribute("data-theme") === "dark" ? "dark" : "default",
  });
</script>
';

ob_start();
?>

<div class="mb-4">
    <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $module['id'] ?>" class="text-muted" style="display: inline-flex; align-items: center; gap: 4px; margin-bottom: 16px;">
        <i class='bx bx-arrow-back'></i> Kembali ke Detail Modul
    </a>
    <h2>Edit Modul</h2>
</div>

<form action="<?= APP_URL ?>/public/modules/edit.php?id=<?= $module['id'] ?>" method="POST" enctype="multipart/form-data">
    <?= csrfField() ?>
    
    <div class="grid" style="grid-template-columns: 2fr 1fr; gap: 24px;">
        <div class="flex-col gap-4">
            <!-- Main Info -->
            <div class="card">
                <div class="card-header">
                    <h3>Informasi Utama</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="title" class="form-label">Judul Modul <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" required value="<?= htmlspecialchars($module['title']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="description" class="form-label">Deskripsi Singkat</label>
                        <textarea id="description" name="description" class="form-control" style="min-height: 80px;"><?= htmlspecialchars($module['description']) ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="content" class="form-label">Isi Materi</label>
                        <textarea id="content" name="content"><?= htmlspecialchars($module['content']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="flex-col gap-4">
            <!-- Settings & Metadata -->
            <div class="card">
                <div class="card-header">
                    <h3>Pengaturan</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="category" class="form-label">Kategori</label>
                        <select id="category" name="category" class="form-control">
                            <?php
                            $cats = [
                                'dasar' => 'Dasar-dasar Tata Busana',
                                'pola' => 'Pembuatan Pola',
                                'menjahit' => 'Teknik Menjahit',
                                'tekstil' => 'Pengetahuan Tekstil',
                                'desain' => 'Desain Busana',
                                'umum' => 'Lain-lain'
                            ];
                            foreach ($cats as $val => $label):
                            ?>
                                <option value="<?= $val ?>" <?= $module['category'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="difficulty" class="form-label">Tingkat Kesulitan</label>
                        <select id="difficulty" name="difficulty" class="form-control">
                            <option value="beginner" <?= $module['difficulty'] === 'beginner' ? 'selected' : '' ?>>Pemula (Beginner)</option>
                            <option value="intermediate" <?= $module['difficulty'] === 'intermediate' ? 'selected' : '' ?>>Menengah (Intermediate)</option>
                            <option value="advanced" <?= $module['difficulty'] === 'advanced' ? 'selected' : '' ?>>Lanjutan (Advanced)</option>
                        </select>
                    </div>
                    
                    <div class="form-group form-check" style="margin-top: 24px;">
                        <input type="checkbox" id="is_published" name="is_published" value="1" <?= $module['is_published'] ? 'checked' : '' ?>>
                        <label for="is_published" style="font-weight: 500;">
                            Rilis / Publish Modul
                            <div class="form-text" style="margin-top: 2px;">Siswa dapat melihat modul ini jika dicentang.</div>
                        </label>
                    </div>
                </div>
            </div>
            
            <!-- File Uploads -->
            <div class="card">
                <div class="card-header">
                    <h3>Media & File</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="thumbnail" class="form-label">Gambar Thumbnail</label>
                        <?php if ($module['thumbnail']): ?>
                            <div style="margin-bottom: 12px; position: relative;">
                                <img src="<?= thumbnailUrl($module['thumbnail']) ?>" style="width: 100%; height: 120px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border-light);">
                            </div>
                        <?php endif; ?>
                        <input type="file" id="thumbnail" name="thumbnail" class="form-control" accept="image/jpeg,image/png,image/webp" style="padding: 8px;">
                        <div class="form-text">Biarkan kosong jika tidak ingin mengubah.</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="file_pdf" class="form-label">File Modul PDF</label>
                        <?php if ($module['file_path']): ?>
                            <div style="margin-bottom: 12px; display: flex; align-items: center; gap: 8px; padding: 8px; background: var(--bg-secondary); border-radius: var(--radius-sm);">
                                <i class='bx bxs-file-pdf text-danger'></i>
                                <span class="text-sm truncate">Terupload: <?= $module['file_path'] ?></span>
                            </div>
                        <?php endif; ?>
                        <input type="file" id="file_pdf" name="file_pdf" class="form-control" accept="application/pdf" style="padding: 8px;">
                        <div class="form-text">Biarkan kosong jika tidak ingin mengubah.</div>
                    </div>
                </div>
            </div>
            
            <!-- Submit -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class='bx bx-save'></i> Simpan Perubahan
                    </button>
                    <a href="<?= APP_URL ?>/public/modules/detail.php?id=<?= $module['id'] ?>" class="btn btn-ghost btn-block mt-2">Batal</a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
