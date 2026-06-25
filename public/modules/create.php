<?php
/**
 * Create Module Form
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/TeacherMiddleware.php';
require_once APP_PATH . '/controllers/ModuleController.php';

TeacherMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ModuleController::create();
}

$pageTitle = 'Tambah Modul Baru';

// Add TinyMCE for rich text editing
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
    setup: function(editor) {
        // Listen for theme changes to update tinymce
        window.addEventListener("themeChanged", function(e) {
            // Note: In a real app, destroying and re-initing TinyMCE might be needed,
            // or using an iframe CSS injection. This is a simplified approach.
        });
    }
  });
</script>
';

ob_start();
?>

<div class="mb-4">
    <a href="<?= APP_URL ?>/public/modules/list.php" class="text-muted" style="display: inline-flex; align-items: center; gap: 4px; margin-bottom: 16px;">
        <i class='bx bx-arrow-back'></i> Kembali ke Daftar
    </a>
    <h2>Tambah Modul Pembelajaran</h2>
</div>

<form action="<?= APP_URL ?>/public/modules/create.php" method="POST" enctype="multipart/form-data">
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
                        <input type="text" id="title" name="title" class="form-control" required placeholder="Contoh: Pengenalan Dasar Tata Busana">
                    </div>
                    
                    <div class="form-group">
                        <label for="description" class="form-label">Deskripsi Singkat</label>
                        <textarea id="description" name="description" class="form-control" style="min-height: 80px;" placeholder="Tuliskan deskripsi singkat tentang modul ini (maksimal 200 karakter)"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="content" class="form-label">Isi Materi</label>
                        <textarea id="content" name="content"></textarea>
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
                            <option value="dasar">Dasar-dasar Tata Busana</option>
                            <option value="pola">Pembuatan Pola</option>
                            <option value="menjahit">Teknik Menjahit</option>
                            <option value="tekstil">Pengetahuan Tekstil</option>
                            <option value="desain">Desain Busana</option>
                            <option value="umum">Lain-lain</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="difficulty" class="form-label">Tingkat Kesulitan</label>
                        <select id="difficulty" name="difficulty" class="form-control">
                            <option value="beginner">Pemula (Beginner)</option>
                            <option value="intermediate">Menengah (Intermediate)</option>
                            <option value="advanced">Lanjutan (Advanced)</option>
                        </select>
                    </div>
                    
                    <div class="form-group form-check" style="margin-top: 24px;">
                        <input type="checkbox" id="is_published" name="is_published" value="1" checked>
                        <label for="is_published" style="font-weight: 500;">
                            Langsung Rilis / Publish
                            <div class="form-text" style="margin-top: 2px;">Siswa akan dapat melihat modul ini.</div>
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
                        <label for="thumbnail" class="form-label">Gambar Thumbnail (Opsional)</label>
                        <input type="file" id="thumbnail" name="thumbnail" class="form-control" accept="image/jpeg,image/png,image/webp" style="padding: 8px;">
                        <div class="form-text">Format: JPG, PNG, WEBP. Maks: 5MB.</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="file_pdf" class="form-label">File Modul PDF (Opsional)</label>
                        <input type="file" id="file_pdf" name="file_pdf" class="form-control" accept="application/pdf" style="padding: 8px;">
                        <div class="form-text">Bahan ajar lengkap yang dapat diunduh siswa. Maks: 10MB.</div>
                    </div>
                </div>
            </div>
            
            <!-- Submit -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class='bx bx-save'></i> Simpan Modul
                    </button>
                    <a href="<?= APP_URL ?>/public/modules/list.php" class="btn btn-ghost btn-block mt-2">Batal</a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
