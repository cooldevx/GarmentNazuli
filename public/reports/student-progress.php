<?php
/**
 * Student Progress Report for Teachers
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/TeacherMiddleware.php';
require_once APP_PATH . '/controllers/ReportController.php';
require_once APP_PATH . '/models/QuizResult.php';

TeacherMiddleware::check();
$user = currentUser();

$stats = ReportController::getTeacherStats($user['id']);

// Format chart data for JS
$chartLabels = [];
$chartValues = [];
$chartColors = [];

// Sort students by average score descending
$recap = $stats['student_recap'];
// Limit to top 15 for the chart so it doesn't get too crowded
$chartData = array_slice($recap, 0, 15);
foreach ($chartData as $stu) {
    $chartLabels[] = truncate($stu['name'], 15);
    $score = round($stu['average_score'] ?? 0, 1);
    $chartValues[] = $score;
    // Color logic
    if ($score >= 85) $chartColors[] = 'rgba(16, 185, 129, 0.8)'; // Success
    elseif ($score >= 70) $chartColors[] = 'rgba(124, 58, 237, 0.8)'; // Primary
    elseif ($score > 0) $chartColors[] = 'rgba(245, 158, 11, 0.8)'; // Warning
    else $chartColors[] = 'rgba(203, 213, 225, 0.8)'; // Slate/Empty
}

$pageTitle = 'Laporan Progres Siswa';

$extraJs = '
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. Render Chart
    const ctx = document.getElementById("studentChart").getContext("2d");
    const textColor = getComputedStyle(document.body).getPropertyValue("--text-secondary").trim() || "#64748b";
    
    const chart = new Chart(ctx, {
        type: "bar",
        data: {
            labels: ' . json_encode($chartLabels) . ',
            datasets: [{
                label: "Rata-rata Nilai",
                data: ' . json_encode($chartValues) . ',
                backgroundColor: ' . json_encode($chartColors) . ',
                borderRadius: 4,
                barThickness: 24
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    grid: { color: "rgba(0,0,0,0.05)" },
                    ticks: { color: textColor }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: textColor }
                }
            }
        }
    });
    
    // 2. Export to Excel
    document.getElementById("btn-export-excel").addEventListener("click", function() {
        const table = document.getElementById("recapTable");
        const clone = table.cloneNode(true);
        
        // Remove elements with data-exclude="true" (Aksi column)
        clone.querySelectorAll("[data-exclude=\"true\"]").forEach(el => el.remove());
        
        const wb = XLSX.utils.table_to_book(clone, {sheet: "Rekap Nilai"});
        XLSX.writeFile(wb, "Rekap_Nilai_Siswa_" + new Date().toISOString().slice(0,10) + ".xlsx");
    });
    
    // 3. Export to PDF
    document.getElementById("btn-export-pdf").addEventListener("click", function() {
        const element = document.getElementById("recapContainer").cloneNode(true);
        element.querySelectorAll("[data-exclude=\"true\"]").forEach(el => el.remove());
        
        const opt = {
            margin:       10,
            filename:     "Rekap_Nilai_Siswa.pdf",
            image:        { type: "jpeg", quality: 0.98 },
            html2canvas:  { scale: 2 },
            jsPDF:        { unit: "mm", format: "a4", orientation: "landscape" }
        };
        
        html2pdf().set(opt).from(element).save();
    });
});
</script>
';

ob_start();
?>

<div class="flex-between mb-4 flex-wrap" style="gap: 16px;">
    <div>
        <h2>Progres Belajar Siswa</h2>
        <p class="text-muted m-0">Memonitor aktivitas, nilai, dan statistik seluruh siswa.</p>
    </div>
    <div style="display: flex; gap: 12px;">
        <button id="btn-export-excel" class="btn btn-outline" style="background: #10b981; color: white; border-color: #10b981;"><i class='bx bx-spreadsheet'></i> Export Excel</button>
        <button id="btn-export-pdf" class="btn btn-outline" style="background: #ef4444; color: white; border-color: #ef4444;"><i class='bx bxs-file-pdf'></i> Export PDF</button>
    </div>
</div>

<!-- Teacher Stats -->
<div class="grid grid-3 mb-4">
    <div class="card" style="background: var(--primary-50); border-color: var(--primary-200);">
        <div class="card-body flex-between">
            <div>
                <div class="text-sm text-primary mb-1 font-medium">Total Siswa Aktif</div>
                <div style="font-size: 28px; font-weight: 700; color: var(--primary-700);">
                    <?= number_format($stats['active_students']) ?>
                </div>
            </div>
            <i class='bx bx-group text-primary' style="font-size: 40px; opacity: 0.5;"></i>
        </div>
    </div>
    
    <div class="card" style="background: var(--success-50); border-color: var(--success-200);">
        <div class="card-body flex-between">
            <div>
                <div class="text-sm text-success mb-1 font-medium">Rata-rata Nilai Kelas</div>
                <div style="font-size: 28px; font-weight: 700; color: var(--success-700);">
                    <?= $stats['avg_class_score'] ?>
                </div>
            </div>
            <i class='bx bx-chart text-success' style="font-size: 40px; opacity: 0.5;"></i>
        </div>
    </div>
    
    <div class="card" style="background: var(--warning-50); border-color: var(--warning-200);">
        <div class="card-body flex-between">
            <div>
                <div class="text-sm text-warning mb-1 font-medium">Penyelesaian Materi (Avg)</div>
                <div style="font-size: 28px; font-weight: 700; color: var(--warning-700);">
                    <?= $stats['class_module_progress'] ?>%
                </div>
            </div>
            <i class='bx bx-book-open text-warning' style="font-size: 40px; opacity: 0.5;"></i>
        </div>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr; gap: 24px;">
    <!-- Chart: Highest to Lowest -->
    <div class="card">
        <div class="card-header">
            <h3>Distribusi Nilai Siswa (Top 15)</h3>
        </div>
        <div class="card-body">
            <div style="height: 300px;">
                <canvas id="studentChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Comprehensive Recap Table -->
    <div class="card" id="recapContainer">
        <div class="card-header">
            <h3>Rekapitulasi Belajar Siswa</h3>
        </div>
        <div class="table-responsive">
            <table id="recapTable" class="table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: var(--bg-alt);">
                        <th style="padding: 12px; text-align: left; border-bottom: 2px solid var(--border-light);">Siswa</th>
                        <th style="padding: 12px; text-align: center; border-bottom: 2px solid var(--border-light);">Api Streak</th>
                        <th style="padding: 12px; text-align: center; border-bottom: 2px solid var(--border-light);">Modul Dibaca</th>
                        <th style="padding: 12px; text-align: center; border-bottom: 2px solid var(--border-light);">Kuis Selesai</th>
                        <th style="padding: 12px; text-align: center; border-bottom: 2px solid var(--border-light);">Rata-rata Nilai</th>
                        <th style="padding: 12px; text-align: right; border-bottom: 2px solid var(--border-light);">Terakhir Aktif</th>
                        <th data-exclude="true" style="padding: 12px; text-align: center; border-bottom: 2px solid var(--border-light);">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recap)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data siswa.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recap as $r): 
                            $avg = round($r['average_score'] ?? 0, 1);
                        ?>
                            <tr style="border-bottom: 1px solid var(--border-light);">
                                <td style="padding: 12px;">
                                    <div class="font-medium text-primary"><?= htmlspecialchars($r['name']) ?></div>
                                    <div class="text-xs text-muted"><?= htmlspecialchars($r['email']) ?></div>
                                </td>
                                <td style="padding: 12px; text-align: center;">
                                    <div style="display: inline-flex; align-items: center; gap: 4px; background: rgba(245, 158, 11, 0.1); padding: 4px 8px; border-radius: var(--radius-sm); color: #F59E0B;">
                                        <i class='bx bxs-flame'></i>
                                        <span style="font-weight: 600; font-size: 14px;"><?= $r['streak_count'] ?? 0 ?> Hari</span>
                                    </div>
                                </td>
                                <td style="padding: 12px; text-align: center;">
                                    <span style="font-weight: 600;"><?= $r['modules_read'] ?></span>
                                    <span class="text-xs text-muted">/ <?= $stats['total_modules'] ?></span>
                                </td>
                                <td style="padding: 12px; text-align: center;">
                                    <span style="font-weight: 600;"><?= $r['quizzes_taken'] ?></span>
                                </td>
                                <td style="padding: 12px; text-align: center;">
                                    <?php if ($avg >= 85): ?>
                                        <span class="badge badge-success" style="font-size: 14px; padding: 4px 8px;"><?= $avg ?></span>
                                    <?php elseif ($avg >= 70): ?>
                                        <span class="badge badge-primary" style="font-size: 14px; padding: 4px 8px;"><?= $avg ?></span>
                                    <?php elseif ($avg > 0): ?>
                                        <span class="badge badge-warning" style="font-size: 14px; padding: 4px 8px;"><?= $avg ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px; text-align: right; font-size: 13px; color: var(--text-muted);">
                                    <?= $r['last_active'] ? date('d M Y, H:i', strtotime($r['last_active'])) : 'Belum pernah' ?>
                                </td>
                                <td data-exclude="true" style="padding: 12px; text-align: center;">
                                    <a href="<?= APP_URL ?>/public/reports/learning-report.php?user_id=<?= $r['user_id'] ?>" class="btn btn-sm btn-outline" title="Lihat Detail Siswa" style="padding: 4px 8px; font-size: 12px;">
                                        <i class='bx bx-show'></i> Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
