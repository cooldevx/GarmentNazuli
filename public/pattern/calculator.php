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
                <div class="flex-between mb-3">
                    <h3 style="margin: 0;">Hasil Perhitungan <span id="res-type" class="text-primary"></span></h3>
                    <button class="btn btn-sm btn-outline text-success" onclick="saveCalculation()" id="btn-save">
                        <i class='bx bx-save'></i> Simpan Hasil
                    </button>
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
                        <li style="padding: 12px 16px; border-bottom: 1px solid var(--border-light);">
                            <div class="flex-between mb-1">
                                <span class="font-medium text-sm text-primary"><?= ucfirst($h['pattern_type']) ?></span>
                                <span class="text-xs text-muted"><?= date('d M', strtotime($h['created_at'])) ?></span>
                            </div>
                            <div class="text-xs text-muted truncate">
                                <?php 
                                $meas = json_decode($h['measurements'], true);
                                $keys = array_keys($meas);
                                echo "LB: " . ($meas['b_lb'] ?? '-') . ", LP: " . ($meas['b_lp'] ?? $meas['r_lp'] ?? '-'); 
                                ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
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

    function switchCalc(type) {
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
    
    async function saveCalculation() {
        const btn = document.getElementById('btn-save');
        btn.disabled = true;
        btn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Menyimpan...';
        
        try {
            const response = await fetch('<?= APP_URL ?>/public/api/pattern_save.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    pattern_type: currentDataType,
                    measurements: currentMeasurements,
                    results: currentResults
                })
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
</script>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
