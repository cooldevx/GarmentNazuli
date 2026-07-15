<?php
/**
 * Pattern Calculator (Hitung Pola Dasar)
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/models/PatternCalculation.php';
require_once APP_PATH . '/models/LearningHistory.php';

AuthMiddleware::check();
$user = currentUser();

// Log history for student
if ($user['role'] === 'student') {
    LearningHistory::log($user['id'], 'practice_pattern', null, null, "/public/pattern/calculator.php");
}

$history = PatternCalculation::byUser($user['id'], 5);

$pageTitle = 'Kalkulator Pola';

$extraCss = "
<style>
    .calc-input {
        background: var(--bg-secondary);
    }
    .result-box {
        background: rgba(124, 58, 237, 0.05);
        border: 1px solid var(--primary-200);
        border-radius: var(--radius-md);
        padding: 16px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .result-box .label {
        font-weight: 500;
        color: var(--text-primary);
    }
    .result-box .value {
        font-family: monospace;
        font-size: 18px;
        font-weight: 700;
        color: var(--primary-700);
        background: white;
        padding: 4px 12px;
        border-radius: 4px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    html[data-theme='dark'] .result-box .value {
        background: var(--bg-card);
    }
    
    /* Tabs for Calculator Type */
    .p-tabs {
        display: flex;
        gap: 12px;
        margin-bottom: 24px;
        border-bottom: 1px solid var(--border-light);
        padding-bottom: 12px;
    }
    .p-tab {
        padding: 8px 16px;
        border-radius: var(--radius-full);
        background: var(--bg-secondary);
        color: var(--text-secondary);
        border: 1px solid transparent;
        cursor: pointer;
        font-weight: 500;
        transition: all 0.2s;
    }
    .p-tab.active {
        background: var(--primary-50);
        color: var(--primary-700);
        border-color: var(--primary-300);
    }
    .p-tab:hover:not(.active) {
        background: var(--bg-hover);
    }
</style>
";

ob_start();
?>

<div class="mb-4">
    <h2>Kalkulator Pola Dasar Pakaian</h2>
    <p class="text-muted m-0">Masukkan ukuran badan Anda (dalam cm) untuk menghitung rumus pola dasar secara otomatis.</p>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr; gap: 24px;">
    <!-- Main Calculator Area -->
    <div class="card">
        <div class="card-body">
            <div class="p-tabs">
                <button class="p-tab active" onclick="switchCalc('badan')">Badan Atas</button>
                <button class="p-tab" onclick="switchCalc('rok')">Rok Dasar</button>
                <button class="p-tab" onclick="switchCalc('lengan')">Lengan</button>
            </div>
            
            <form id="calc-form">
                <!-- Badan Form -->
                <div id="form-badan" class="calc-section">
                    <div class="grid grid-2" style="gap: 16px;">
                        <div class="form-group">
                            <label class="form-label">Lingkar Badan (LB)</label>
                            <input type="number" id="b_lb" class="form-control calc-input" placeholder="Contoh: 88" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Lingkar Pinggang (LP)</label>
                            <input type="number" id="b_lp" class="form-control calc-input" placeholder="Contoh: 68" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Lingkar Leher (LL)</label>
                            <input type="number" id="b_ll" class="form-control calc-input" placeholder="Contoh: 36" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Lebar Punggung (Lp)</label>
                            <input type="number" id="b_lpu" class="form-control calc-input" placeholder="Contoh: 34" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Panjang Punggung (Pp)</label>
                            <input type="number" id="b_ppu" class="form-control calc-input" placeholder="Contoh: 38" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Panjang Muka (PM)</label>
                            <input type="number" id="b_pm" class="form-control calc-input" placeholder="Contoh: 33" required>
                        </div>
                    </div>
                    
                    <div class="flex-between mt-4">
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('calc-form').reset(); hideResults();">Reset</button>
                        <button type="button" class="btn btn-primary" onclick="calculateBadan()">Hitung Pola Badan</button>
                    </div>
                </div>
                
                <!-- Rok Form -->
                <div id="form-rok" class="calc-section" style="display: none;">
                    <div class="grid grid-2" style="gap: 16px;">
                        <div class="form-group">
                            <label class="form-label">Lingkar Pinggang (LP)</label>
                            <input type="number" id="r_lp" class="form-control calc-input" placeholder="Contoh: 68" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Lingkar Panggul (LPa)</label>
                            <input type="number" id="r_lpa" class="form-control calc-input" placeholder="Contoh: 94" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tinggi Panggul (TPa)</label>
                            <input type="number" id="r_tpa" class="form-control calc-input" placeholder="Contoh: 18" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Panjang Rok (PR)</label>
                            <input type="number" id="r_pr" class="form-control calc-input" placeholder="Contoh: 60" required>
                        </div>
                    </div>
                    <div class="flex-between mt-4">
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('calc-form').reset(); hideResults();">Reset</button>
                        <button type="button" class="btn btn-primary" onclick="calculateRok()">Hitung Pola Rok</button>
                    </div>
                </div>
                
                <!-- Lengan Form -->
                <div id="form-lengan" class="calc-section" style="display: none;">
                    <div class="grid grid-2" style="gap: 16px;">
                        <div class="form-group">
                            <label class="form-label">Lingkar Kerung Lengan (LKL)</label>
                            <input type="number" id="l_lkl" class="form-control calc-input" placeholder="Contoh: 44" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tinggi Puncak Lengan (TPL)</label>
                            <input type="number" id="l_tpl" class="form-control calc-input" placeholder="Contoh: 13" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Panjang Lengan (PL)</label>
                            <input type="number" id="l_pl" class="form-control calc-input" placeholder="Contoh: 55" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Lingkar Pergelangan Lengan (LPeL)</label>
                            <input type="number" id="l_lpel" class="form-control calc-input" placeholder="Contoh: 22" required>
                        </div>
                    </div>
                    <div class="flex-between mt-4">
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('calc-form').reset(); hideResults();">Reset</button>
                        <button type="button" class="btn btn-primary" onclick="calculateLengan()">Hitung Pola Lengan</button>
                    </div>
                </div>
            </form>
            
            <!-- Results Area -->
            <div id="results-area" style="display: none; margin-top: 30px; border-top: 1px solid var(--border-light); padding-top: 24px;">
                <div class="flex-between mb-3 flex-wrap" style="gap: 12px;">
                    <h3 style="margin: 0;">Hasil Perhitungan <span id="res-type" class="text-primary"></span></h3>
                    
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <input type="text" id="pattern-name" class="form-control form-control-sm" placeholder="Nama Pola (Opsional)" style="width: 200px;">
                        <button class="btn btn-sm btn-outline text-success" onclick="saveCalculation()" id="btn-save">
                            <i class='bx bx-save'></i> Simpan Hasil
                        </button>
                    </div>
                </div>
                
                <div id="results-content">
                    <!-- Injected by JS -->
                </div>
                
                <div class="alert alert-info mt-3" style="font-size: 13px;">
                    <i class='bx bx-info-circle'></i> Rumus yang digunakan adalah standar sistem metrik (Sistem Soen). Gunakan hasil ini untuk menggambar di Kanvas Pola.
                </div>
            </div>
            
        </div>
    </div>
    
    <!-- Sidebar -->
    <div class="flex-col gap-4">
        <div class="card">
            <div class="card-header">
                <h3>Riwayat Hitungan</h3>
            </div>
            <div class="card-body p-0">
                <?php if (empty($history)): ?>
                    <p class="text-center text-muted text-sm py-4 m-0">Belum ada riwayat tersimpan.</p>
                <?php else: ?>
                    <ul style="list-style: none; margin: 0; padding: 0;">
                        <?php foreach ($history as $h): ?>
                        <?php 
                        $meas = json_decode($h['measurements'], true);
                        if (is_string($meas)) $meas = json_decode($meas, true);
                        $jsonMeas = htmlspecialchars(json_encode($meas), ENT_QUOTES, 'UTF-8');
                        $pName = htmlspecialchars($h['pattern_name'] ?? '');
                        ?>
                        <li style="padding: 12px 16px; border-bottom: 1px solid var(--border-light); cursor: pointer; transition: background 0.2s;" 
                            class="hover-bg-light history-item" 
                            data-id="<?= $h['id'] ?>"
                            data-type="<?= $h['pattern_type'] ?>"
                            data-name="<?= htmlspecialchars($h['pattern_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            data-meas="<?= htmlspecialchars(json_encode($meas), ENT_QUOTES, 'UTF-8') ?>">
                            <div class="flex-between mb-1 pointer-events-none">
                                <span class="font-medium text-sm text-primary">
                                    <?= !empty($h['pattern_name']) ? htmlspecialchars($h['pattern_name']) : ucfirst($h['pattern_type']) ?>
                                </span>
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span class="text-xs text-muted"><?= date('d M', strtotime($h['created_at'])) ?></span>
                                    <button class="delete-btn" onclick="deleteHistory(event, <?= $h['id'] ?>)" title="Hapus Riwayat">
                                        <i class='bx bx-trash'></i>
                                    </button>
                                </div>
                            </div>
                            <div class="text-xs text-muted truncate pointer-events-none">
                                <?php 
                                echo "LB: " . ($meas['b_lb'] ?? '-') . ", LP: " . ($meas['b_lp'] ?? $meas['r_lp'] ?? '-'); 
                                ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    
                    <style>
                        .hover-bg-light:hover { background: rgba(0,0,0,0.02); }
                        html[data-theme='dark'] .hover-bg-light:hover { background: rgba(255,255,255,0.05); }
                        .pointer-events-none { pointer-events: none; }
                        .history-item .delete-btn {
                            opacity: 0;
                            transition: opacity 0.2s;
                            padding: 2px 6px;
                            font-size: 11px;
                            border-radius: 4px;
                            border: 1px solid var(--danger-300, #fca5a5);
                            color: var(--danger-600, #dc2626);
                            background: transparent;
                            cursor: pointer;
                            flex-shrink: 0;
                        }
                        .history-item:hover .delete-btn {
                            opacity: 1;
                        }
                        .history-item .delete-btn:hover {
                            background: var(--danger-50, #fef2f2);
                        }
                        html[data-theme='dark'] .history-item .delete-btn:hover {
                            background: rgba(220,38,38,0.15);
                        }
                    </style>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card" style="background: var(--gradient-primary); color: white;">
            <div class="card-body text-center">
                <i class='bx bx-pen' style="font-size: 40px; margin-bottom: 16px;"></i>
                <h3 style="color: white; font-size: 16px; margin-bottom: 8px;">Mulai Menggambar</h3>
                <p style="color: rgba(255,255,255,0.8); font-size: 13px; margin-bottom: 16px;">Gunakan hasil perhitungan ini ke kanvas latihan.</p>
                <a href="<?= APP_URL ?>/public/pattern/practice.php" class="btn" style="background: white; color: var(--primary-700); width: 100%;">
                    Buka Kanvas Pola
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    let currentDataType = '';
    let currentMeasurements = {};
    let currentResults = {};
    let currentEditId = null;

    function switchCalc(type) {
        currentEditId = null; // Reset edit mode if they switch tab
        document.getElementById('pattern-name').value = '';
        document.querySelectorAll('.p-tab').forEach(b => b.classList.remove('active'));
        event.currentTarget.classList.add('active');
        
        document.querySelectorAll('.calc-section').forEach(s => s.style.display = 'none');
        document.getElementById('form-' + type).style.display = 'block';
        hideResults();
    }
    
    function hideResults() {
        document.getElementById('results-area').style.display = 'none';
        document.getElementById('btn-save').disabled = false;
        document.getElementById('btn-save').innerHTML = "<i class='bx bx-save'></i> Simpan Hasil";
    }
    
    function showResults(type, title, measurements, results) {
        currentDataType = type;
        currentMeasurements = measurements;
        currentResults = results;
        
        document.getElementById('res-type').innerText = title;
        const container = document.getElementById('results-content');
        container.innerHTML = '';
        
        results.forEach(r => {
            container.innerHTML += `
                <div class="result-box">
                    <div class="label">${r.label}</div>
                    <div class="value">${r.value} <span style="font-size:12px; color:var(--text-muted);">cm</span></div>
                </div>
            `;
        });
        
        document.getElementById('results-area').style.display = 'block';
    }
    
    function calculateBadan() {
        const lb = parseFloat(document.getElementById('b_lb').value);
        const lp = parseFloat(document.getElementById('b_lp').value);
        const ll = parseFloat(document.getElementById('b_ll').value);
        const lpu = parseFloat(document.getElementById('b_lpu').value);
        const ppu = parseFloat(document.getElementById('b_ppu').value);
        const pm = parseFloat(document.getElementById('b_pm').value);
        
        if (!lb || !lp || !ll || !lpu || !ppu || !pm) {
            alert('Harap isi semua ukuran badan terlebih dahulu.');
            return;
        }
        
        const measurements = { b_lb: lb, b_lp: lp, b_ll: ll, b_lpu: lpu, b_ppu: ppu, b_pm: pm };
        
        // Rumus Pola Badan Dasar Sistem Soen
        const results = [
            { label: 'Lebar Muka (1/4 LB + 1)', value: (lb / 4 + 1).toFixed(1) },
            { label: 'Lebar Punggung (1/4 LB - 1)', value: (lb / 4 - 1).toFixed(1) },
            { label: 'Kerung Leher Muka (1/6 LL + 2)', value: (ll / 6 + 2).toFixed(1) },
            { label: 'Kerung Leher Belakang (1/6 LL + 1)', value: (ll / 6 + 1).toFixed(1) },
            { label: 'Lebar Bahu Muka', value: (12).toFixed(1) }, // Standard
            { label: 'Kupnat Pinggang Muka (1/10 LP + 1)', value: (lp / 10 + 1).toFixed(1) },
            { label: 'Panjang Sisi (1/4 LB - 2)', value: (lb / 4 - 2).toFixed(1) }
        ];
        
        showResults('badan', 'Badan Atas', measurements, results);
    }
    
    function calculateRok() {
        const lp = parseFloat(document.getElementById('r_lp').value);
        const lpa = parseFloat(document.getElementById('r_lpa').value);
        const tpa = parseFloat(document.getElementById('r_tpa').value);
        const pr = parseFloat(document.getElementById('r_pr').value);
        
        if (!lp || !lpa || !tpa || !pr) {
            alert('Harap isi semua ukuran rok terlebih dahulu.');
            return;
        }
        
        const measurements = { r_lp: lp, r_lpa: lpa, r_tpa: tpa, r_pr: pr };
        
        const results = [
            { label: 'Lebar Pinggang Muka (1/4 LP + 1 + 3)', value: (lp / 4 + 1 + 3).toFixed(1) }, // +3 kupnat
            { label: 'Lebar Pinggang Belakang (1/4 LP - 1 + 3)', value: (lp / 4 - 1 + 3).toFixed(1) },
            { label: 'Lebar Panggul Muka (1/4 LPa + 1)', value: (lpa / 4 + 1).toFixed(1) },
            { label: 'Lebar Panggul Belakang (1/4 LPa - 1)', value: (lpa / 4 - 1).toFixed(1) },
            { label: 'Tinggi Panggul', value: tpa.toFixed(1) },
            { label: 'Panjang Rok', value: pr.toFixed(1) }
        ];
        
        showResults('rok', 'Rok Dasar', measurements, results);
    }
    
    function calculateLengan() {
        const lkl = parseFloat(document.getElementById('l_lkl').value);
        const tpl = parseFloat(document.getElementById('l_tpl').value);
        const pl = parseFloat(document.getElementById('l_pl').value);
        const lpel = parseFloat(document.getElementById('l_lpel').value);
        
        if (!lkl || !tpl || !pl || !lpel) {
            alert('Harap isi semua ukuran lengan terlebih dahulu.');
            return;
        }
        
        const measurements = { l_lkl: lkl, l_tpl: tpl, l_pl: pl, l_lpel: lpel };
        
        const results = [
            { label: 'Lebar Lengan Atas (1/2 LKL - 1)', value: (lkl / 2 - 1).toFixed(1) },
            { label: 'Garis Miring Puncak (1/2 LKL)', value: (lkl / 2).toFixed(1) },
            { label: 'Panjang Lengan', value: pl.toFixed(1) },
            { label: '1/2 Lingkar Pergelangan', value: (lpel / 2).toFixed(1) }
        ];
        
        showResults('lengan', 'Lengan Dasar', measurements, results);
    }
    
    // Bind click events for history items
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.history-item').forEach(item => {
            item.addEventListener('click', (e) => {
                // Ignore if clicked on the delete button
                if (e.target.closest('.delete-btn')) return;
                
                const el = e.currentTarget;
                const id = el.getAttribute('data-id');
                const type = el.getAttribute('data-type');
                const name = el.getAttribute('data-name');
                const measStr = el.getAttribute('data-meas');
                let meas = {};
                try {
                    meas = JSON.parse(measStr);
                } catch(err) {
                    console.error('Failed to parse measurements', err);
                }
                loadHistory(id, type, name, meas);
            });
        });
    });

    function loadHistory(id, type, name, measurements) {
        currentEditId = id;
        
        // Switch tab visually without resetting edit mode
        document.querySelectorAll('.p-tab').forEach(b => b.classList.remove('active'));
        // Map type to tab label
        const tabType = type === 'badan' || type === 'badan_atas' ? 'badan' : type;
        const tabEl = document.querySelector(`.p-tab[onclick="switchCalc('${tabType}')"]`);
        if (tabEl) tabEl.classList.add('active');
        
        document.querySelectorAll('.calc-section').forEach(s => s.style.display = 'none');
        const formSection = document.getElementById('form-' + tabType);
        if (formSection) formSection.style.display = 'block';
        hideResults();
        
        // Populate inputs
        for (const [key, value] of Object.entries(measurements)) {
            const el = document.getElementById(key);
            if (el) el.value = value;
        }
        
        // Populate name
        document.getElementById('pattern-name').value = name;
        
        // Auto calculate
        if (type === 'badan') calculateBadan();
        else if (type === 'rok') calculateRok();
        else if (type === 'lengan') calculateLengan();
        
        // Restore currentEditId because switchCalc (if called) would reset it
        currentEditId = id;
    }
    
    async function saveCalculation() {
        const btn = document.getElementById('btn-save');
        btn.disabled = true;
        btn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Menyimpan...';
        
        try {
            const payload = {
                pattern_type: currentDataType,
                measurements: currentMeasurements,
                results: currentResults
            };
            
            const patternName = document.getElementById('pattern-name').value.trim();
            if (patternName) payload.pattern_name = patternName;
            
            if (currentEditId) {
                payload.id = currentEditId;
            }

            const response = await fetch('<?= APP_URL ?>/public/api/pattern_save.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            
            const data = await response.json();
            if (data.success) {
                btn.innerHTML = '<i class="bx bx-check"></i> Tersimpan!';
                btn.classList.replace('btn-outline', 'btn-success');
                // Optional: reload to show in history
                setTimeout(() => window.location.reload(), 1000);
            } else {
                alert(data.message || 'Gagal menyimpan');
                btn.disabled = false;
                btn.innerHTML = '<i class="bx bx-save"></i> Coba Lagi';
            }
        } catch (error) {
            alert('Terjadi kesalahan jaringan.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bx bx-save"></i> Coba Lagi';
        }
    }
    async function deleteHistory(e, id) {
        e.stopPropagation(); // Don't trigger the loadHistory click
        if (!confirm('Hapus riwayat hitungan ini? Tindakan ini tidak bisa dibatalkan.')) return;
        
        const listItem = e.target.closest('.history-item');
        const btn = e.target.closest('.delete-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i>';
        
        try {
            const res = await fetch('<?= APP_URL ?>/public/api/pattern_delete.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (data.success) {
                // Animate and remove item
                listItem.style.transition = 'opacity 0.3s, max-height 0.3s';
                listItem.style.overflow = 'hidden';
                listItem.style.opacity = '0';
                listItem.style.maxHeight = '0';
                setTimeout(() => {
                    listItem.remove();
                    // If no items left, show empty message
                    const ul = document.querySelector('.history-item');
                    if (!ul) {
                        document.querySelector('.card-body.p-0').innerHTML = '<p class="text-center text-muted text-sm py-4 m-0">Belum ada riwayat tersimpan.</p>';
                    }
                }, 350);
                // Clear edit mode if the deleted item was being edited
                if (currentEditId == id) {
                    currentEditId = null;
                    document.getElementById('pattern-name').value = '';
                }
            } else {
                alert(data.message || 'Gagal menghapus.');
                btn.disabled = false;
                btn.innerHTML = '<i class="bx bx-trash"></i>';
            }
        } catch (err) {
            alert('Terjadi kesalahan jaringan.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bx bx-trash"></i>';
        }
    }
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
