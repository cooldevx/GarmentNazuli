<?php
/**
 * Video Management Page (Teacher/Admin)
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/TeacherMiddleware.php';
require_once APP_PATH . '/models/VideoTutorial.php';
require_once APP_PATH . '/models/Module.php';
require_once APP_PATH . '/controllers/VideoController.php';

TeacherMiddleware::check();
$user = currentUser();

// Handle form submission (create/edit) inline
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug: Log POST data
    error_log('POST Data: ' . print_r($_POST, true));
    error_log('FILES Data: ' . print_r($_FILES, true));
    
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        VideoController::delete(intval($_POST['id']));
    } elseif (isset($_POST['id']) && !empty($_POST['id'])) {
        VideoController::update(intval($_POST['id']));
    } else {
        VideoController::create();
    }
}

// Get videos for this teacher (or all for admin)
$query = "SELECT v.*, m.title as module_title, u.name as teacher_name
          FROM video_tutorials v 
          LEFT JOIN modules m ON v.module_id = m.id
          LEFT JOIN users u ON v.teacher_id = u.id";

if ($user['role'] !== 'admin') {
    $query .= " WHERE v.teacher_id = ?";
    $videos = Database::fetchAll($query . " ORDER BY v.created_at DESC", [$user['id']]);
} else {
    $videos = Database::fetchAll($query . " ORDER BY v.created_at DESC", []);
}

// Get modules for dropdown
$modules = Module::byTeacher($user['id']);
if ($user['role'] === 'admin') {
    $modules = Module::all(false);
}

$pageTitle = 'Kelola Video Tutorial';

ob_start();
?>

<div class="flex-between mb-4">
    <h2>Kelola Video Tutorial</h2>
    <button type="button" class="btn btn-primary" onclick="openModal('modal-add-video')">
        <i class='bx bx-plus'></i> Tambah Video Baru
    </button>
</div>

<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Thumbnail & Judul</th>
                    <?php if ($user['role'] === 'admin'): ?>
                    <th>Guru</th>
                    <?php endif; ?>
                    <th>Terkait Modul</th>
                    <th>Durasi</th>
                    <th style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($videos)): ?>
                <tr>
                    <td colspan="<?= $user['role'] === 'admin' ? 5 : 4 ?>" class="text-center py-4 text-muted">Belum ada video tutorial. Klik tombol Tambah Video Baru.</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($videos as $v): ?>
                    <tr>
                        <td>
                            <div style="display: flex; gap: 12px; align-items: center;">
                                <div style="width: 80px; height: 50px; background: var(--gray-200); border-radius: 4px; overflow: hidden; flex-shrink: 0;">
                                    <?php if ($v['thumbnail']): ?>
                                        <img src="<?= $v['thumbnail'] ?>" style="width: 100%; height: 100%; object-fit: cover;" alt="<?= htmlspecialchars($v['title']) ?>">
                                    <?php else: ?>
                                        <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: var(--gray-400);">
                                            <i class='bx bx-video' style="font-size: 24px;"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="font-medium"><?= htmlspecialchars($v['title'] ?? '') ?></div>
                                    <div class="text-xs text-muted">Ditambahkan <?= date('d M Y', strtotime($v['created_at'])) ?></div>
                                </div>
                            </div>
                        </td>
                        <?php if ($user['role'] === 'admin'): ?>
                        <td><?= htmlspecialchars($v['teacher_name'] ?? '-') ?></td>
                        <?php endif; ?>
                        <td>
                            <?php if ($v['module_title']): ?>
                                <span class="badge badge-primary text-xs"><?= htmlspecialchars(truncate($v['module_title'], 30)) ?></span>
                            <?php else: ?>
                                <span class="text-muted text-sm">- Tidak terkait -</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($v['duration'] ?? '-') ?></td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <a href="<?= APP_URL ?>/public/videos/detail.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline text-info" title="Lihat">
                                    <i class='bx bx-show'></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline text-primary" title="Edit" onclick='editVideo(<?= json_encode($v, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'>
                                    <i class='bx bx-edit'></i>
                                </button>
                                <form action="" method="POST" style="margin: 0;" onsubmit="return confirm('Hapus video ini?')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $v['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-ghost text-danger" title="Hapus">
                                        <i class='bx bx-trash'></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form -->
<style>
    .modal-overlay {
        position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000;
        display: flex; align-items: center; justify-content: center;
        opacity: 0; visibility: hidden; transition: all 0.3s;
    }
    .modal-overlay.active { opacity: 1; visibility: visible; }
    .modal-content {
        background: var(--bg-card); width: 100%; max-width: 600px;
        border-radius: var(--radius-lg); box-shadow: var(--shadow-xl);
        transform: translateY(-20px); transition: transform 0.3s;
        max-height: 90vh; overflow-y: auto;
    }
    .modal-overlay.active .modal-content { transform: translateY(0); }
    .modal-header { padding: 20px 24px; border-bottom: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; }
    .modal-body { padding: 24px; }
    .modal-footer { padding: 16px 24px; border-top: 1px solid var(--border-light); display: flex; justify-content: flex-end; gap: 12px; }
    .video-type-option { display: none; }
    .video-type-option.active { display: block; }
</style>

<div class="modal-overlay" id="modal-add-video">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modal-title">Tambah Video Tutorial</h3>
            <button class="btn btn-ghost" onclick="closeModal('modal-add-video')" style="padding: 4px;"><i class='bx bx-x text-2xl'></i></button>
        </div>
        <form action="" method="POST" id="video-form" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="id" id="video_id" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="title" class="form-label">Judul Video <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="video_type" class="form-label">Jenis Video <span class="text-danger">*</span></label>
                    <select id="video_type" name="video_type" class="form-control" onchange="toggleVideoInput()">
                        <option value="youtube">Link YouTube</option>
                        <option value="upload">Unggah File</option>
                    </select>
                </div>
                
                <div id="video-url-option" class="form-group video-type-option active">
                    <label for="video_url" class="form-label">URL Video (YouTube link) <span class="text-danger">*</span></label>
                    <input type="url" id="video_url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                    <div class="form-text">Masukkan link YouTube yang valid. Thumbnail akan di-generate otomatis.</div>
                </div>
                
                <div id="video-file-option" class="form-group video-type-option">
                    <label for="video_file" class="form-label">File Video <span class="text-danger">*</span></label>
                    <input type="file" id="video_file" name="video_file" class="form-control" accept="video/mp4,video/webm,video/ogg">
                    <div class="form-text">Format: MP4, WebM, OGG. Maksimal 100MB.</div>
                </div>
                
                <div class="grid grid-2" style="gap: 16px;">
                    <div class="form-group">
                        <label for="module_id" class="form-label">Kaitkan dengan Modul</label>
                        <select id="module_id" name="module_id" class="form-control">
                            <option value="">- Tidak dikaitkan -</option>
                            <?php foreach ($modules as $m): ?>
                                <option value="<?= $m['id'] ?>"><?= htmlspecialchars(truncate($m['title'], 40)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="duration" class="form-label">Durasi (Opsional)</label>
                        <input type="text" id="duration" name="duration" class="form-control" placeholder="Contoh: 12:45">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="thumbnail_file" class="form-label">Thumbnail (Opsional)</label>
                    <input type="file" id="thumbnail_file" name="thumbnail_file" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                    <div class="form-text">Upload gambar thumbnail (JPG, PNG, WebP). Maks 5MB.</div>
                </div>
                
                <div class="form-group">
                    <label for="description" class="form-label">Deskripsi</label>
                    <textarea id="description" name="description" class="form-control" rows="4"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-add-video')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Video</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
        document.getElementById(id).classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
        document.body.style.overflow = '';
        
        // Reset form - but preserve CSRF token!
        const form = document.getElementById('video-form');
        const csrfToken = form.querySelector('input[name="csrf_token"]').value;
        form.reset();
        form.querySelector('input[name="csrf_token"]').value = csrfToken;
        
        document.getElementById('video_id').value = '';
        document.getElementById('modal-title').innerText = 'Tambah Video Tutorial';
        document.getElementById('video_type').value = 'youtube';
        toggleVideoInput();
    }
    
    function toggleVideoInput() {
        const type = document.getElementById('video_type').value;
        const urlOption = document.getElementById('video-url-option');
        const fileOption = document.getElementById('video-file-option');
        
        if (type === 'upload') {
            urlOption.classList.remove('active');
            fileOption.classList.add('active');
            document.getElementById('video_url').removeAttribute('required');
            document.getElementById('video_file').setAttribute('required', 'required');
        } else {
            urlOption.classList.add('active');
            fileOption.classList.remove('active');
            document.getElementById('video_url').setAttribute('required', 'required');
            document.getElementById('video_file').removeAttribute('required');
        }
    }
    
    function editVideo(video) {
        document.getElementById('video_id').value = video.id;
        document.getElementById('title').value = video.title;
        document.getElementById('module_id').value = video.module_id || '';
        document.getElementById('duration').value = video.duration || '';
        document.getElementById('description').value = video.description || '';
        
        // Set video type
        if (video.video_type === 'direct') {
            document.getElementById('video_type').value = 'upload';
            document.getElementById('video_url').value = video.video_url;
        } else {
            document.getElementById('video_type').value = video.video_type;
            document.getElementById('video_url').value = video.video_url;
        }
        
        toggleVideoInput();
        document.getElementById('modal-title').innerText = 'Edit Video Tutorial';
        openModal('modal-add-video');
    }
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
