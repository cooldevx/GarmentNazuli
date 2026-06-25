<?php
/**
 * Interactive Pattern Canvas (HTML5 Canvas)
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/PatternPractice.php';
require_once APP_PATH . '/models/PatternCalculation.php';

AuthMiddleware::check();
$user = currentUser();

// Get past drawings
$drawings = PatternPractice::byUser($user['id']);

// Get recent calculations to show as reference
$calcs = PatternCalculation::byUser($user['id'], 3);

$pageTitle = 'Latihan Menggambar Pola';

$extraCss = "
<style>
    .canvas-container {
        position: relative;
        width: 100%;
        height: 600px;
        background: white;
        border: 2px solid var(--border-light);
        border-radius: var(--radius-md);
        overflow: hidden;
        cursor: crosshair;
        background-image: linear-gradient(var(--gray-200) 1px, transparent 1px),
                          linear-gradient(90deg, var(--gray-200) 1px, transparent 1px);
        background-size: 20px 20px; /* Grid background */
    }
    
    html[data-theme='dark'] .canvas-container {
        background-color: var(--gray-800);
        background-image: linear-gradient(var(--gray-700) 1px, transparent 1px),
                          linear-gradient(90deg, var(--gray-700) 1px, transparent 1px);
    }
    
    #drawing-canvas {
        position: absolute;
        top: 0; left: 0;
        z-index: 2;
    }
    
    #grid-canvas {
        position: absolute;
        top: 0; left: 0;
        z-index: 1;
        pointer-events: none;
    }
    
    .toolbar {
        display: flex;
        gap: 10px;
        padding: 12px;
        background: var(--bg-card);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-md);
        margin-bottom: 16px;
        flex-wrap: wrap;
        align-items: center;
    }
    
    .tool-btn {
        width: 40px; height: 40px;
        display: flex; align-items: center; justify-content: center;
        border: 1px solid var(--border-light);
        border-radius: var(--radius-sm);
        background: var(--bg-secondary);
        color: var(--text-secondary);
        font-size: 20px;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .tool-btn:hover { background: var(--bg-hover); color: var(--primary-600); }
    .tool-btn.active { background: var(--primary-100); color: var(--primary-700); border-color: var(--primary-300); }
    html[data-theme='dark'] .tool-btn.active { background: rgba(124, 58, 237, 0.2); }
    
    .color-picker {
        width: 40px; height: 40px;
        padding: 2px;
        border: 1px solid var(--border-light);
        border-radius: var(--radius-sm);
        cursor: pointer;
    }
    
    .size-picker {
        width: 80px;
        padding: 8px;
        border: 1px solid var(--border-light);
        border-radius: var(--radius-sm);
        background: var(--bg-secondary);
        color: var(--text-primary);
    }
    
    .drawing-gallery {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 16px;
    }
    
    .drawing-item {
        border: 1px solid var(--border-light);
        border-radius: var(--radius-sm);
        overflow: hidden;
        background: var(--bg-card);
    }
    
    .drawing-thumb {
        width: 100%;
        height: 150px;
        object-fit: cover;
        background: white;
        border-bottom: 1px solid var(--border-light);
    }
</style>
";

ob_start();
?>

<div class="flex-between mb-4 flex-wrap" style="gap: 16px;">
    <div>
        <h2>Kanvas Menggambar Pola</h2>
        <p class="text-muted m-0">Gunakan alat ukur dan garis untuk latihan membuat pola tata busana digital.</p>
    </div>
    <div style="display: flex; gap: 8px;">
        <button class="btn btn-outline" onclick="clearCanvas()">
            <i class='bx bx-trash'></i> Bersihkan Kanvas
        </button>
        <button class="btn btn-primary" onclick="openSaveModal()">
            <i class='bx bx-save'></i> Simpan Gambar
        </button>
    </div>
</div>

<div class="grid" style="grid-template-columns: 3fr 1fr; gap: 24px;">
    
    <!-- Left: Canvas Workspace -->
    <div style="grid-column: 1 / -1; @media(min-width: 992px) { grid-column: span 1; }">
        <div class="toolbar">
            <button class="tool-btn active" data-tool="pen" title="Pensil Bebas"><i class='bx bx-pencil'></i></button>
            <button class="tool-btn" data-tool="line" title="Garis Lurus"><i class='bx bx-minus'></i></button>
            <button class="tool-btn" data-tool="curve" title="Garis Lengkung (Panggul/Kerung)"><i class='bx bx-shape-circle'></i></button>
            <button class="tool-btn" data-tool="eraser" title="Penghapus"><i class='bx bx-eraser'></i></button>
            
            <div style="width: 1px; height: 24px; background: var(--border-light); margin: 0 8px;"></div>
            
            <input type="color" id="color-picker" class="color-picker" value="#000000" title="Warna Garis">
            
            <select id="line-width" class="size-picker" title="Tebal Garis">
                <option value="1">1px</option>
                <option value="2" selected>2px</option>
                <option value="4">4px</option>
                <option value="8">8px</option>
            </select>
            
            <div style="width: 1px; height: 24px; background: var(--border-light); margin: 0 8px;"></div>
            
            <button class="btn btn-sm btn-ghost" onclick="toggleGrid()" id="btn-grid"><i class='bx bx-grid-alt'></i> Sembunyikan Grid</button>
        </div>
        
        <div class="canvas-container" id="canvas-container">
            <canvas id="grid-canvas"></canvas>
            <canvas id="drawing-canvas"></canvas>
        </div>
        
        <div class="text-xs text-muted mt-2">
            * 1 kotak grid mewakili area 2x2 cm pada skala nyata.
        </div>
    </div>
    
    <!-- Right: Sidebar -->
    <div class="flex-col gap-4">
        <!-- Reference Calculations -->
        <div class="card">
            <div class="card-header">
                <h3>Referensi Ukuran</h3>
            </div>
            <div class="card-body p-0">
                <?php if (empty($calcs)): ?>
                    <div class="p-3 text-center text-sm text-muted">
                        Belum ada hitungan pola. <br><a href="<?= APP_URL ?>/public/pattern/calculator.php" class="text-primary">Hitung dulu di sini.</a>
                    </div>
                <?php else: ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php foreach ($calcs as $c): ?>
                            <div style="padding: 12px; border-bottom: 1px solid var(--border-light);">
                                <div class="font-medium text-sm text-primary mb-2"><?= ucfirst($c['pattern_type']) ?></div>
                                <div style="font-size: 12px; color: var(--text-secondary);">
                                    <?php 
                                    $res = json_decode($c['results'], true);
                                    if (is_array($res)) {
                                        foreach (array_slice($res, 0, 4) as $r) {
                                            echo "<div class='flex-between'><span>{$r['label']}</span> <strong>{$r['value']}</strong></div>";
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Gallery -->
        <div class="card">
            <div class="card-header">
                <h3>Koleksi Pola Saya</h3>
            </div>
            <div class="card-body">
                <?php if (empty($drawings)): ?>
                    <p class="text-muted text-sm m-0">Belum ada gambar pola yang disimpan.</p>
                <?php else: ?>
                    <div class="drawing-gallery">
                        <?php foreach ($drawings as $d): ?>
                            <div class="drawing-item">
                                <img src="<?= UPLOAD_URL ?>/patterns/<?= $d['file_path'] ?>" class="drawing-thumb" onclick="window.open(this.src, '_blank')" style="cursor:zoom-in;">
                                <div style="padding: 8px;">
                                    <div class="text-xs font-medium truncate" title="<?= htmlspecialchars($d['title']) ?>"><?= htmlspecialchars($d['title']) ?></div>
                                    <div class="flex-between mt-2">
                                        <span class="badge badge-secondary" style="font-size: 9px; padding: 2px 4px;"><?= ucfirst($d['pattern_type']) ?></span>
                                        <form action="<?= APP_URL ?>/public/pattern/delete.php" method="POST" onsubmit="return confirm('Hapus gambar ini?')" style="margin:0;">
                                            <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                            <button type="submit" style="background:none; border:none; color:var(--danger); cursor:pointer;"><i class='bx bx-trash'></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Save Modal -->
<div class="modal-overlay" id="modal-save">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h3 style="margin:0;">Simpan Pola</h3>
            <button class="btn btn-ghost" onclick="document.getElementById('modal-save').classList.remove('active')" style="padding:4px;"><i class='bx bx-x text-2xl'></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Nama Pola</label>
                <input type="text" id="save-title" class="form-control" placeholder="Contoh: Pola Badan Belakang">
            </div>
            <div class="form-group">
                <label class="form-label">Jenis Pola</label>
                <select id="save-type" class="form-control">
                    <option value="badan">Badan</option>
                    <option value="rok">Rok</option>
                    <option value="lengan">Lengan</option>
                    <option value="custom">Bebas</option>
                </select>
            </div>
            
            <!-- Preview -->
            <div style="margin-top: 16px; border: 1px solid var(--border-light); background: white; padding: 4px; border-radius: var(--radius-sm);">
                <img id="save-preview" src="" style="width: 100%; height: auto; max-height: 150px; object-fit: contain;">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="document.getElementById('modal-save').classList.remove('active')">Batal</button>
            <button class="btn btn-primary" id="btn-confirm-save" onclick="saveToServer()">Simpan ke Koleksi</button>
        </div>
    </div>
</div>

<script>
    // --- Canvas Logic ---
    const container = document.getElementById('canvas-container');
    const canvas = document.getElementById('drawing-canvas');
    const ctx = canvas.getContext('2d');
    
    // Resize canvas to fit container
    function resizeCanvas() {
        canvas.width = container.clientWidth;
        canvas.height = container.clientHeight;
        
        // Background white needed for image export
        ctx.fillStyle = "white";
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        
        // Reset stroke properties after resize
        ctx.strokeStyle = document.getElementById('color-picker').value;
        ctx.lineWidth = document.getElementById('line-width').value;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
    }
    
    window.addEventListener('resize', resizeCanvas);
    
    // Grid background toggle
    let showGrid = true;
    function toggleGrid() {
        showGrid = !showGrid;
        if (showGrid) {
            container.style.backgroundImage = 'linear-gradient(var(--gray-200) 1px, transparent 1px), linear-gradient(90deg, var(--gray-200) 1px, transparent 1px)';
            document.getElementById('btn-grid').innerHTML = "<i class='bx bx-grid-alt'></i> Sembunyikan Grid";
        } else {
            container.style.backgroundImage = 'none';
            document.getElementById('btn-grid').innerHTML = "<i class='bx bx-grid-alt'></i> Tampilkan Grid";
        }
    }
    
    // Drawing State
    let isDrawing = false;
    let currentTool = 'pen';
    let startX = 0;
    let startY = 0;
    let savedImageData = null; // For shape previewing
    
    // Setup Tools
    document.querySelectorAll('.tool-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.tool-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentTool = this.dataset.tool;
        });
    });
    
    document.getElementById('color-picker').addEventListener('change', function() {
        if (currentTool !== 'eraser') ctx.strokeStyle = this.value;
    });
    
    document.getElementById('line-width').addEventListener('change', function() {
        ctx.lineWidth = this.value;
    });
    
    // Mouse Events
    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseup', stopDrawing);
    canvas.addEventListener('mouseout', stopDrawing);
    
    // Touch Events for mobile
    canvas.addEventListener('touchstart', handleTouch);
    canvas.addEventListener('touchmove', handleTouch);
    canvas.addEventListener('touchend', stopDrawing);
    
    function handleTouch(e) {
        e.preventDefault();
        const touch = e.touches[0];
        const mouseEvent = new MouseEvent(e.type === 'touchstart' ? 'mousedown' : 'mousemove', {
            clientX: touch.clientX,
            clientY: touch.clientY
        });
        canvas.dispatchEvent(mouseEvent);
    }
    
    function getMousePos(e) {
        const rect = canvas.getBoundingClientRect();
        return {
            x: e.clientX - rect.left,
            y: e.clientY - rect.top
        };
    }
    
    function startDrawing(e) {
        isDrawing = true;
        const pos = getMousePos(e);
        startX = pos.x;
        startY = pos.y;
        
        ctx.beginPath();
        ctx.moveTo(startX, startY);
        
        // Save canvas state before drawing shapes
        if (currentTool === 'line' || currentTool === 'curve') {
            savedImageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        }
        
        // Set eraser mode
        if (currentTool === 'eraser') {
            ctx.globalCompositeOperation = "destination-out";
            ctx.lineWidth = parseInt(document.getElementById('line-width').value) * 3; // Thicker eraser
        } else {
            ctx.globalCompositeOperation = "source-over";
            ctx.lineWidth = document.getElementById('line-width').value;
            ctx.strokeStyle = document.getElementById('color-picker').value;
        }
    }
    
    function draw(e) {
        if (!isDrawing) return;
        const pos = getMousePos(e);
        
        if (currentTool === 'pen' || currentTool === 'eraser') {
            ctx.lineTo(pos.x, pos.y);
            ctx.stroke();
        } 
        else if (currentTool === 'line') {
            // Restore previous state to clear preview line
            ctx.putImageData(savedImageData, 0, 0);
            ctx.beginPath();
            ctx.moveTo(startX, startY);
            ctx.lineTo(pos.x, pos.y);
            ctx.stroke();
        }
        else if (currentTool === 'curve') {
            // Simple quadratic curve for armholes/necklines
            ctx.putImageData(savedImageData, 0, 0);
            ctx.beginPath();
            ctx.moveTo(startX, startY);
            // Control point is corner of bounding box
            ctx.quadraticCurveTo(startX, pos.y, pos.x, pos.y);
            ctx.stroke();
        }
    }
    
    function stopDrawing() {
        if (!isDrawing) return;
        isDrawing = false;
        ctx.closePath();
        // Reset composite operation
        ctx.globalCompositeOperation = "source-over";
    }
    
    function clearCanvas() {
        if (confirm('Bersihkan seluruh kanvas?')) {
            ctx.fillStyle = "white";
            ctx.fillRect(0, 0, canvas.width, canvas.height);
        }
    }
    
    // Save functionality
    function openSaveModal() {
        const dataUrl = canvas.toDataURL("image/png");
        document.getElementById('save-preview').src = dataUrl;
        document.getElementById('modal-save').classList.add('active');
    }
    
    async function saveToServer() {
        const title = document.getElementById('save-title').value;
        if (!title) {
            alert('Judul pola harus diisi');
            return;
        }
        
        const btn = document.getElementById('btn-confirm-save');
        btn.disabled = true;
        btn.innerHTML = 'Menyimpan...';
        
        const dataUrl = canvas.toDataURL("image/png");
        const type = document.getElementById('save-type').value;
        
        try {
            const response = await fetch('<?= APP_URL ?>/public/api/canvas_save.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    title: title,
                    pattern_type: type,
                    image_data: dataUrl
                })
            });
            
            const data = await response.json();
            if (data.success) {
                alert('Berhasil disimpan ke koleksi!');
                window.location.reload();
            } else {
                alert('Gagal menyimpan: ' + data.message);
                btn.disabled = false;
                btn.innerHTML = 'Simpan ke Koleksi';
            }
        } catch (error) {
            alert('Kesalahan jaringan');
            btn.disabled = false;
            btn.innerHTML = 'Simpan ke Koleksi';
        }
    }
    
    // Initialize
    setTimeout(resizeCanvas, 100);
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
