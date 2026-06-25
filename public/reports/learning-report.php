<?php
/**
 * Learning Report Page
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/controllers/ReportController.php';

AuthMiddleware::check();
$user = currentUser();

// Students view their own. Admins can view any student by ID, defaults to their own empty state if not specified.
$targetId = $user['id'];
$isViewingOther = false;
$targetUser = $user;

if ($user['role'] === 'admin' && isset($_GET['user_id'])) {
    $targetId = intval($_GET['user_id']);
    require_once APP_PATH . '/models/User.php';
    $targetUser = User::findById($targetId);
    if (!$targetUser) {
        setFlash('danger', 'Pengguna tidak ditemukan.');
        redirectBack();
    }
    $isViewingOther = true;
}

$stats = ReportController::getStudentStats($targetId);

// Format chart data for JS
$chartLabels = [];
$chartValues = [];
$days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

// Fill last 7 days
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dayName = $days[date('w', strtotime($date))];
    $chartLabels[] = $dayName;
    
    // Find value for this date
    $val = 0;
    foreach ($stats['chart_data'] as $d) {
        if ($d['date'] === $date) {
            $val = round($d['seconds'] / 60); // In minutes
            break;
        }
    }
    $chartValues[] = $val;
}

$pageTitle = 'Laporan Belajar';

// Add Chart.js
$extraJs = '
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById("studyChart").getContext("2d");
    
    // Get CSS variables for colors
    const style = getComputedStyle(document.body);
    const primaryColor = style.getPropertyValue("--primary-500").trim() || "#7c3aed";
    const primaryLight = style.getPropertyValue("--primary-100").trim() || "#ede9fe";
    const textColor = style.getPropertyValue("--text-secondary").trim() || "#64748b";
    
    const chart = new Chart(ctx, {
        type: "bar",
        data: {
            labels: ' . json_encode($chartLabels) . ',
            datasets: [{
                label: "Waktu Belajar (Menit)",
                data: ' . json_encode($chartValues) . ',
                backgroundColor: primaryColor,
                borderRadius: 4,
                barThickness: 30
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
    
    // Update chart on theme change
    window.addEventListener("themeChanged", function() {
        const newStyle = getComputedStyle(document.body);
        chart.options.scales.y.ticks.color = newStyle.getPropertyValue("--text-secondary").trim();
        chart.options.scales.x.ticks.color = newStyle.getPropertyValue("--text-secondary").trim();
        chart.options.scales.y.grid.color = document.documentElement.getAttribute("data-theme") === "dark" ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)";
        chart.update();
    });
});
</script>
';

ob_start();
?>

<div class="flex-between mb-4 flex-wrap" style="gap: 16px;">
    <div>
        <h2>Laporan Aktivitas Belajar</h2>
        <?php if ($isViewingOther): ?>
            <p class="text-muted m-0">Melihat laporan dari: <strong><?= htmlspecialchars($targetUser['name']) ?></strong></p>
        <?php else: ?>
            <p class="text-muted m-0">Pantau perkembangan dan statistik pembelajaran Anda.</p>
        <?php endif; ?>
    </div>
    
    <div>
        <button class="btn btn-outline" onclick="window.print()"><i class='bx bx-printer'></i> Cetak Laporan</button>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr 300px; gap: 24px;">
    <!-- Main Content -->
    <div class="flex-col gap-4">
        <!-- Overview Stats -->
        <div class="grid grid-2" style="gap: 16px;">
            <div class="card">
                <div class="card-body flex-between">
                    <div>
                        <div class="text-sm text-muted mb-1">Total Waktu Belajar</div>
                        <div style="font-size: 24px; font-weight: 700; color: var(--text-primary);">
                            <?php 
                            $h = floor($stats['total_time'] / 3600);
                            $m = floor(($stats['total_time'] % 3600) / 60);
                            echo "{$h}j {$m}m";
                            ?>
                        </div>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--primary-100); color: var(--primary-600); display: flex; align-items: center; justify-content: center; font-size: 24px;">
                        <i class='bx bx-time'></i>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body flex-between">
                    <div>
                        <div class="text-sm text-muted mb-1">Rata-rata Nilai Kuis</div>
                        <div style="font-size: 24px; font-weight: 700; color: <?= $stats['avg_score'] >= 70 ? 'var(--success)' : 'var(--danger)' ?>;">
                            <?= number_format($stats['avg_score'], 1) ?>
                        </div>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: <?= $stats['avg_score'] >= 70 ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)' ?>; color: <?= $stats['avg_score'] >= 70 ? 'var(--success)' : 'var(--danger)' ?>; display: flex; align-items: center; justify-content: center; font-size: 24px;">
                        <i class='bx bx-chart'></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Chart -->
        <div class="card">
            <div class="card-header">
                <h3>Aktivitas 7 Hari Terakhir</h3>
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="studyChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Recent History -->
        <div class="card">
            <div class="card-header">
                <h3>Aktivitas Terakhir</h3>
            </div>
            <div class="card-body p-0">
                <?php
                $recentHistory = LearningHistory::byUser($targetId, 10);
                if (empty($recentHistory)): ?>
                    <p class="text-center text-muted p-4 m-0">Belum ada aktivitas yang dicatat.</p>
                <?php else: ?>
                    <table class="table" style="margin: 0; width: 100%; border-collapse: collapse;">
                        <tbody>
                            <?php foreach ($recentHistory as $h): ?>
                                <tr style="border-bottom: 1px solid var(--border-light);">
                                    <td style="padding: 12px 16px;">
                                        <?php
                                        $icon = 'bx-circle'; $color = 'var(--text-muted)'; $text = '';
                                        switch($h['action_type']) {
                                            case 'view_module': $icon = 'bx-book-open'; $color = 'var(--primary-500)'; $text = 'Membaca modul ' . htmlspecialchars($h['module_title']); break;
                                            case 'watch_video': $icon = 'bx-play-circle'; $color = 'var(--danger)'; $text = 'Menonton video tutorial'; break;
                                            case 'take_quiz': $icon = 'bx-task'; $color = 'var(--warning)'; $text = 'Mengerjakan kuis'; break;
                                            case 'practice_pattern': $icon = 'bx-pen'; $color = 'var(--success)'; $text = 'Latihan pola'; break;
                                            default: $icon = 'bx-log-in'; $color = 'var(--info)'; $text = 'Aktivitas sistem';
                                        }
                                        ?>
                                        <div style="display: flex; align-items: center; gap: 12px;">
                                            <i class='bx <?= $icon ?>' style="font-size: 20px; color: <?= $color ?>;"></i>
                                            <span style="font-size: 14px; font-weight: 500;"><?= $text ?></span>
                                        </div>
                                    </td>
                                    <td style="padding: 12px 16px; text-align: right; color: var(--text-muted); font-size: 13px;">
                                        <?= timeAgo($h['accessed_at']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Sidebar -->
    <div class="flex-col gap-4">
        <div class="card text-center">
            <div class="card-body">
                <div style="width: 80px; height: 80px; border-radius: 50%; background: var(--warning); color: white; display: flex; align-items: center; justify-content: center; font-size: 40px; margin: 0 auto 16px; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);">
                    <i class='bx bxs-flame'></i>
                </div>
                <h3 style="font-size: 32px; margin-bottom: 4px;"><?= $stats['streak'] ?> Hari</h3>
                <p class="text-muted text-sm">Streak Belajar Berturut-turut</p>
                
                <hr style="border: none; border-top: 1px solid var(--border-light); margin: 20px 0;">
                
                <div class="flex-between">
                    <span class="text-sm text-muted">Total Kuis</span>
                    <span class="font-bold"><?= $stats['total_quizzes'] ?></span>
                </div>
            </div>
        </div>
        
        <?php if ($stats['avg_score'] < 70 && $stats['total_quizzes'] > 0): ?>
            <div class="alert alert-warning">
                <i class='bx bx-info-circle'></i>
                <div style="font-size: 13px;">Rata-rata nilai kuis Anda di bawah 70. Disarankan untuk mengulang kembali materi yang telah dipelajari.</div>
            </div>
        <?php elseif ($stats['avg_score'] >= 85): ?>
            <div class="alert alert-success">
                <i class='bx bx-medal'></i>
                <div style="font-size: 13px;">Luar biasa! Pemahaman Anda sangat baik. Pertahankan prestasinya.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
