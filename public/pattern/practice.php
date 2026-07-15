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
    .canvas-viewport {
        position: relative;
        width: 100%;
        height: 600px;
        border: 2px solid var(--border-light);
        border-radius: var(--radius-md);
        overflow: auto;
        background: var(--gray-100);
    }
    
    html[data-theme='dark'] .canvas-viewport {
        background: var(--gray-900);
    }
    
    .canvas-workspace {
        position: relative;
        background: white;
        cursor: crosshair;
        background-image: linear-gradient(var(--gray-200) 1px, transparent 1px),
                          linear-gradient(90deg, var(--gray-200) 1px, transparent 1px);
        background-size: 20px 20px; /* Grid background */
        transform-origin: top left;
    }
    
    html[data-theme='dark'] .canvas-workspace {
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
            <button class="tool-btn" data-tool="pan" title="Geser Kanvas (Pan)"><i class='bx bx-hand'></i></button>
            <button class="tool-btn active" data-tool="pen" title="Pensil Bebas"><i class='bx bx-pencil'></i></button>
            <button class="tool-btn" data-tool="polygon" title="Pena Pola (Vektor)"><i class='bx bx-vector'></i></button>
            <button class="tool-btn" data-tool="eraser" title="Penghapus"><i class='bx bx-eraser'></i></button>
            <button class="tool-btn" id="btn-undo" title="Urungkan (Undo)" onclick="undo()" type="button"><i class='bx bx-undo'></i></button>
            
            <div style="width: 1px; height: 24px; background: var(--border-light); margin: 0 8px;"></div>
            
            <button class="btn btn-sm btn-ghost" onclick="setZoom(currentZoom - 0.2)" title="Zoom Out"><i class='bx bx-zoom-out'></i></button>
            <span id="zoom-val" class="text-xs font-medium" style="min-width: 40px; text-align: center;">100%</span>
            <button class="btn btn-sm btn-ghost" onclick="setZoom(currentZoom + 0.2)" title="Zoom In"><i class='bx bx-zoom-in'></i></button>
            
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
            
            <div style="width: 1px; height: 24px; background: var(--border-light); margin: 0 8px;"></div>
            
            <input type="file" id="image-upload" accept="image/*" style="display: none;" onchange="loadImage(event)">
            <button class="btn btn-sm btn-outline" onclick="document.getElementById('image-upload').click()" title="Sisipkan Gambar untuk Dijiplak"><i class='bx bx-image-add'></i> Gambar</button>
            
            <div id="image-controls" style="display: none; align-items: center; gap: 8px;">
                <label for="image-opacity" class="text-xs text-muted m-0" style="margin-bottom:0;">Opasitas:</label>
                <input type="range" id="image-opacity" min="10" max="100" value="50" style="width: 60px;" onchange="updateOpacity(this.value)" oninput="updateOpacity(this.value)">
                <button class="btn btn-sm btn-ghost text-danger" onclick="removeImage()" title="Hapus Gambar" style="padding: 2px 6px;"><i class='bx bx-trash'></i></button>
            </div>
        </div>
        
        <div id="polygon-controls" style="display: none; padding: 8px 12px; background: var(--bg-card); border: 1px solid var(--border-light); border-radius: var(--radius-md); margin-bottom: 16px; align-items: center; gap: 12px; flex-wrap: wrap;">
            <span class="text-sm text-muted"><i class='bx bx-info-circle'></i> <b>Pena Pola:</b> Klik kanvas untuk titik baru.</span>
            
            <div style="display: flex; background: var(--bg-secondary); border-radius: var(--radius-sm); border: 1px solid var(--border-light); overflow: hidden; margin-left: 12px;">
                <button class="btn btn-sm poly-mode-btn" style="background: var(--primary-100); color: var(--primary-700);" id="pmode-edit" onclick="setPolyMode('edit')"><i class='bx bx-move'></i> Geser & Gambar</button>
                <button class="btn btn-sm poly-mode-btn" id="pmode-add" onclick="setPolyMode('add')"><i class='bx bx-plus'></i> Tambah Titik</button>
                <button class="btn btn-sm poly-mode-btn" id="pmode-del" onclick="setPolyMode('del')"><i class='bx bx-minus'></i> Hapus Titik</button>
            </div>
            
            <div style="flex-grow: 1;"></div>
            <button class="btn btn-sm btn-ghost text-danger" onclick="cancelPolygon()">Batal</button>
            <button class="btn btn-sm btn-primary" onclick="finishPolygon()"><i class='bx bx-check'></i> Terapkan Garis</button>
        </div>
        
        <div class="canvas-viewport" id="viewport">
            <div id="workspace-wrapper" style="width: 2000px; height: 2000px; transform-origin: top left;">
                <div class="canvas-workspace" id="canvas-container" style="width: 2000px; height: 2000px;">
                    <canvas id="grid-canvas" width="2000" height="2000"></canvas>
                    <canvas id="drawing-canvas" width="2000" height="2000"></canvas>
                    <img id="trace-image" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); max-width: 100%; max-height: 100%; z-index: 1; opacity: 0.5; display: none; pointer-events: none;">
                </div>
            </div>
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
    
    let currentZoom = 1;
    function setZoom(newZoom) {
        currentZoom = Math.max(0.2, Math.min(newZoom, 4));
        document.getElementById('zoom-val').innerText = Math.round(currentZoom * 100) + '%';
        document.getElementById('canvas-container').style.transform = `scale(${currentZoom})`;
        document.getElementById('workspace-wrapper').style.width = `${2000 * currentZoom}px`;
        document.getElementById('workspace-wrapper').style.height = `${2000 * currentZoom}px`;
    }

    // Initialize canvas once (no resize needed for universal canvas)
    function initCanvas() {
        ctx.strokeStyle = document.getElementById('color-picker').value;
        ctx.lineWidth = document.getElementById('line-width').value;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        
        // Center the viewport initially
        const viewport = document.getElementById('viewport');
        viewport.scrollLeft = (2000 - viewport.clientWidth) / 2;
        viewport.scrollTop = (2000 - viewport.clientHeight) / 2;
    }
    
    // Grid background toggle
    let showGrid = true;
    function toggleGrid() {
        showGrid = !showGrid;
        if (showGrid) {
            container.style.backgroundImage = '';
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
    
    // Polygon State (Vector Tool)
    let pathNodes = []; // array of {x, y}
    let pathControls = []; // array of {x, y, isManual}
    let activeNode = -1;
    let activeControl = -1;
    let polygonSavedImageData = null;
    let polyMode = 'edit'; // 'edit', 'add', 'del'
    let polyHistory = [];
    
    function setPolyMode(mode) {
        polyMode = mode;
        document.querySelectorAll('.poly-mode-btn').forEach(b => {
            b.style.background = 'transparent';
            b.style.color = 'inherit';
        });
        const activeBtn = document.getElementById('pmode-' + mode);
        activeBtn.style.background = 'var(--primary-100)';
        activeBtn.style.color = 'var(--primary-700)';
    }

    function savePolyHistory() {
        polyHistory.push({
            nodes: JSON.parse(JSON.stringify(pathNodes)),
            controls: JSON.parse(JSON.stringify(pathControls))
        });
        if (polyHistory.length > 20) polyHistory.shift();
    }

    // History State for Undo
    let canvasHistory = [];
    const maxHistory = 20;
    
    function saveHistoryState() {
        if (canvasHistory.length >= maxHistory) {
            canvasHistory.shift();
        }
        canvasHistory.push(ctx.getImageData(0, 0, canvas.width, canvas.height));
    }
    
    function undo() {
        if (currentTool === 'polygon') {
            if (polyHistory.length > 0) {
                let state = polyHistory.pop();
                pathNodes = state.nodes;
                pathControls = state.controls;
                drawPolygonOverlay();
            }
            return;
        }
        if (canvasHistory.length > 0) {
            const previousState = canvasHistory.pop();
            ctx.putImageData(previousState, 0, 0);
            if (currentTool === 'polygon') {
                polygonSavedImageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                drawPolygonOverlay();
            }
        }
    }
    
    // Setup Tools
    document.querySelectorAll('.tool-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (currentTool === 'polygon' && this.dataset.tool !== 'polygon') {
                if (pathNodes.length > 0) finishPolygon();
                document.getElementById('polygon-controls').style.display = 'none';
            }
            
            document.querySelectorAll('.tool-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentTool = this.dataset.tool;
            
            container.style.cursor = currentTool === 'pan' ? 'grab' : 'crosshair';
            
            if (currentTool === 'polygon') {
                document.getElementById('polygon-controls').style.display = 'flex';
                polygonSavedImageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                pathNodes = [];
                pathControls = [];
                polyHistory = [];
                setPolyMode('edit');
            }
        });
    });
    
    document.getElementById('color-picker').addEventListener('change', function() {
        if (currentTool !== 'eraser') ctx.strokeStyle = this.value;
        if (currentTool === 'polygon') drawPolygonOverlay();
    });
    
    document.getElementById('line-width').addEventListener('change', function() {
        ctx.lineWidth = this.value;
        if (currentTool === 'polygon') drawPolygonOverlay();
    });

    // Polygon functions
    function finishPolygon() {
        if (pathNodes.length === 0) return;
        saveHistoryState();
        ctx.putImageData(polygonSavedImageData, 0, 0);
        drawPolygonPath(false); // Draw without handles
        pathNodes = [];
        pathControls = [];
        polyHistory = [];
        activeNode = -1;
        activeControl = -1;
        polygonSavedImageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
    }
    
    function cancelPolygon() {
        if (polygonSavedImageData) ctx.putImageData(polygonSavedImageData, 0, 0);
        pathNodes = [];
        pathControls = [];
        polyHistory = [];
        activeNode = -1;
        activeControl = -1;
    }

    function drawPolygonPath(showHandles = true) {
        if (pathNodes.length === 0) return;
        ctx.lineWidth = document.getElementById('line-width').value;
        ctx.strokeStyle = document.getElementById('color-picker').value;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.globalCompositeOperation = "source-over";
        
        ctx.beginPath();
        ctx.moveTo(pathNodes[0].x, pathNodes[0].y);
        
        for (let i = 1; i < pathNodes.length; i++) {
            let cp = pathControls[i - 1];
            ctx.quadraticCurveTo(cp.x, cp.y, pathNodes[i].x, pathNodes[i].y);
        }
        ctx.stroke();
        
        if (showHandles) {
            // Draw handle guide lines
            ctx.lineWidth = 1;
            ctx.strokeStyle = "rgba(150, 150, 150, 0.7)";
            for (let i = 0; i < pathControls.length; i++) {
                ctx.beginPath();
                ctx.moveTo(pathNodes[i].x, pathNodes[i].y);
                ctx.lineTo(pathControls[i].x, pathControls[i].y);
                ctx.lineTo(pathNodes[i+1].x, pathNodes[i+1].y);
                ctx.stroke();
            }

            // Draw Control Points (Orange)
            for (let i = 0; i < pathControls.length; i++) {
                let cp = pathControls[i];
                ctx.beginPath();
                ctx.arc(cp.x, cp.y, 4, 0, Math.PI * 2);
                ctx.fillStyle = "white";
                ctx.strokeStyle = "#f59e0b";
                ctx.lineWidth = 2;
                ctx.fill();
                ctx.stroke();
            }

            // Draw Anchor Nodes (Blue)
            for (let i = 0; i < pathNodes.length; i++) {
                ctx.beginPath();
                ctx.arc(pathNodes[i].x, pathNodes[i].y, 5, 0, Math.PI * 2);
                ctx.fillStyle = "white";
                ctx.strokeStyle = "#3b82f6";
                ctx.lineWidth = 2;
                ctx.fill();
                ctx.stroke();
            }
        }
    }
    
    function drawPolygonOverlay() {
        if (currentTool !== 'polygon') return;
        if (polygonSavedImageData) ctx.putImageData(polygonSavedImageData, 0, 0);
        drawPolygonPath(true);
    }
    
    // Mouse Events
    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseup', stopDrawing);
    canvas.addEventListener('mouseout', stopDrawing);
    canvas.addEventListener('dblclick', function(e) {
        if (currentTool === 'polygon') finishPolygon();
    });
    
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
    
    let isPanning = false;
    let panStartX, panStartY, scrollStartX, scrollStartY;
    let penLastX = 0, penLastY = 0, penPrevMidX = 0, penPrevMidY = 0;

    function getMousePos(e) {
        const rect = canvas.getBoundingClientRect();
        return {
            x: (e.clientX - rect.left) / currentZoom,
            y: (e.clientY - rect.top) / currentZoom
        };
    }
    
    function startDrawing(e) {
        // Only left click or touch
        if (e.type === 'mousedown' && e.button !== 0) return;
        
        if (currentTool === 'pan') {
            isPanning = true;
            panStartX = e.clientX;
            panStartY = e.clientY;
            scrollStartX = document.getElementById('viewport').scrollLeft;
            scrollStartY = document.getElementById('viewport').scrollTop;
            container.style.cursor = 'grabbing';
            return;
        }

        const pos = getMousePos(e);
        
        if (currentTool === 'polygon') {
            activeNode = -1;
            activeControl = -1;
            
            // 1. Check controls first
            for (let i = 0; i < pathControls.length; i++) {
                const dx = pathControls[i].x - pos.x;
                const dy = pathControls[i].y - pos.y;
                if (dx*dx + dy*dy <= 64) {
                    if (polyMode === 'add') {
                        savePolyHistory();
                        pathNodes.splice(i + 1, 0, {x: pathControls[i].x, y: pathControls[i].y});
                        pathControls.splice(i, 1); // remove clicked control
                        let n1 = pathNodes[i];
                        let n2 = pathNodes[i+1];
                        let n3 = pathNodes[i+2];
                        pathControls.splice(i, 0, {x: (n1.x + n2.x)/2, y: (n1.y + n2.y)/2, isManual: false});
                        pathControls.splice(i+1, 0, {x: (n2.x + n3.x)/2, y: (n2.y + n3.y)/2, isManual: false});
                        drawPolygonOverlay();
                        return;
                    } else if (polyMode === 'edit') {
                        savePolyHistory();
                        activeControl = i;
                        isDrawing = true;
                        return;
                    }
                }
            }
            
            // 2. Check nodes
            for (let i = 0; i < pathNodes.length; i++) {
                const dx = pathNodes[i].x - pos.x;
                const dy = pathNodes[i].y - pos.y;
                if (dx*dx + dy*dy <= 64) {
                    if (polyMode === 'del') {
                        savePolyHistory();
                        pathNodes.splice(i, 1);
                        if (pathNodes.length === 0) {
                            pathControls = [];
                        } else if (i === 0) {
                            pathControls.splice(0, 1);
                        } else if (i === pathNodes.length) {
                            pathControls.splice(i - 1, 1);
                        } else {
                            pathControls.splice(i - 1, 2, {
                                x: (pathNodes[i-1].x + pathNodes[i].x)/2,
                                y: (pathNodes[i-1].y + pathNodes[i].y)/2,
                                isManual: false
                            });
                        }
                        drawPolygonOverlay();
                        return;
                    } else if (polyMode === 'edit') {
                        savePolyHistory();
                        activeNode = i;
                        isDrawing = true;
                        return;
                    }
                }
            }
            
            // 3. Add new node (only if in edit or add mode on empty space)
            if (polyMode === 'edit' || polyMode === 'add') {
                savePolyHistory();
                pathNodes.push({x: pos.x, y: pos.y});
                if (pathNodes.length > 1) {
                    let prev = pathNodes[pathNodes.length - 2];
                    pathControls.push({
                        x: (prev.x + pos.x) / 2,
                        y: (prev.y + pos.y) / 2,
                        isManual: false
                    });
                }
                activeNode = pathNodes.length - 1;
                isDrawing = true;
                drawPolygonOverlay();
            }
            return;
        }
        
        saveHistoryState();
        
        isDrawing = true;
        startX = pos.x;
        startY = pos.y;
        
        // Set eraser mode
        if (currentTool === 'eraser') {
            ctx.globalCompositeOperation = "destination-out";
            ctx.lineWidth = parseInt(document.getElementById('line-width').value) * 3; // Thicker eraser
            ctx.fillStyle = "#000000"; // Any color works for erasing
        } else {
            ctx.globalCompositeOperation = "source-over";
            ctx.lineWidth = document.getElementById('line-width').value;
            ctx.strokeStyle = document.getElementById('color-picker').value;
            ctx.fillStyle = ctx.strokeStyle; // For single click dot
        }
        
        if (currentTool === 'pen' || currentTool === 'eraser') {
            penLastX = pos.x;
            penLastY = pos.y;
            penPrevMidX = pos.x;
            penPrevMidY = pos.y;
            
            // Draw a smooth dot if user just clicks without dragging
            ctx.beginPath();
            ctx.arc(pos.x, pos.y, ctx.lineWidth / 2, 0, Math.PI * 2);
            ctx.fill();
        } else {
            ctx.beginPath();
            ctx.moveTo(startX, startY);
        }
    }
    
    function draw(e) {
        if (isPanning && currentTool === 'pan') {
            const dx = e.clientX - panStartX;
            const dy = e.clientY - panStartY;
            document.getElementById('viewport').scrollLeft = scrollStartX - dx;
            document.getElementById('viewport').scrollTop = scrollStartY - dy;
            return;
        }

        if (!isDrawing) return;
        const pos = getMousePos(e);
        
        if (currentTool === 'polygon') {
            if (activeNode !== -1) {
                pathNodes[activeNode].x = pos.x;
                pathNodes[activeNode].y = pos.y;
                
                // Keep connected automatic controls centered
                if (activeNode > 0 && !pathControls[activeNode - 1].isManual) {
                    pathControls[activeNode - 1].x = (pathNodes[activeNode - 1].x + pathNodes[activeNode].x) / 2;
                    pathControls[activeNode - 1].y = (pathNodes[activeNode - 1].y + pathNodes[activeNode].y) / 2;
                }
                if (activeNode < pathNodes.length - 1 && !pathControls[activeNode].isManual) {
                    pathControls[activeNode].x = (pathNodes[activeNode].x + pathNodes[activeNode + 1].x) / 2;
                    pathControls[activeNode].y = (pathNodes[activeNode].y + pathNodes[activeNode + 1].y) / 2;
                }
                
                drawPolygonOverlay();
            } else if (activeControl !== -1) {
                pathControls[activeControl].x = pos.x;
                pathControls[activeControl].y = pos.y;
                pathControls[activeControl].isManual = true;
                drawPolygonOverlay();
            }
            return;
        }
        
        if (currentTool === 'pen' || currentTool === 'eraser') {
            const midX = (penLastX + pos.x) / 2;
            const midY = (penLastY + pos.y) / 2;
            
            ctx.beginPath();
            ctx.moveTo(penPrevMidX, penPrevMidY);
            ctx.quadraticCurveTo(penLastX, penLastY, midX, midY);
            ctx.stroke();
            
            penPrevMidX = midX;
            penPrevMidY = midY;
            penLastX = pos.x;
            penLastY = pos.y;
        } 
    }
    
    function stopDrawing() {
        if (isPanning) {
            isPanning = false;
            container.style.cursor = 'grab';
            return;
        }

        if (!isDrawing) return;
        isDrawing = false;
        
        if (currentTool === 'polygon') {
            activeNode = -1;
            activeControl = -1;
            return;
        }
        
        if (currentTool === 'pen' || currentTool === 'eraser') {
            ctx.beginPath();
            ctx.moveTo(penPrevMidX, penPrevMidY);
            ctx.lineTo(penLastX, penLastY);
            ctx.stroke();
        }
        
        ctx.closePath();
        // Reset composite operation
        ctx.globalCompositeOperation = "source-over";
    }
    
    function clearCanvas() {
        if (confirm('Bersihkan seluruh kanvas?')) {
            saveHistoryState();
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        }
    }
    
    // Save functionality
    function getExportImageData() {
        const tempCanvas = document.createElement('canvas');
        tempCanvas.width = canvas.width;
        tempCanvas.height = canvas.height;
        const tCtx = tempCanvas.getContext('2d');
        
        tCtx.fillStyle = "white";
        tCtx.fillRect(0, 0, tempCanvas.width, tempCanvas.height);
        
        tCtx.drawImage(canvas, 0, 0);
        return tempCanvas.toDataURL("image/png");
    }

    function openSaveModal() {
        const dataUrl = getExportImageData();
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
        
        const dataUrl = getExportImageData();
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
    
    // Trace Image Logic
    const traceImg = document.getElementById('trace-image');
    const imageControls = document.getElementById('image-controls');
    
    function loadImage(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                traceImg.src = e.target.result;
                traceImg.style.display = 'block';
                imageControls.style.display = 'flex';
            };
            reader.readAsDataURL(file);
        }
    }
    
    function updateOpacity(val) {
        traceImg.style.opacity = val / 100;
    }
    
    function removeImage() {
        traceImg.src = '';
        traceImg.style.display = 'none';
        imageControls.style.display = 'none';
        document.getElementById('image-upload').value = '';
    }

    // Initialize
    setTimeout(initCanvas, 100);
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
