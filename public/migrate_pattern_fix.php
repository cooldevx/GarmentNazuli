<?php
/**
 * Migration: Fix pattern_calculations table for proper delete functionality
 * Run this once by visiting: /public/run_migrate.php
 */
require_once dirname(__DIR__) . '/app/config/app.php';
require_once APP_PATH . '/config/Database.php';

$pdo = Database::getInstance()->getConnection();

$results = [];

try {
    // Step 1: Check if pattern_type is ENUM - change to VARCHAR if so
    $colInfo = $pdo->query("SHOW COLUMNS FROM pattern_calculations LIKE 'pattern_type'")->fetch();
    
    if ($colInfo && strpos($colInfo['Type'], 'enum') !== false) {
        $pdo->exec("ALTER TABLE pattern_calculations MODIFY COLUMN pattern_type VARCHAR(50) NOT NULL DEFAULT 'badan'");
        $results[] = ['status' => 'ok', 'msg' => "Kolom pattern_type berhasil diubah dari ENUM ke VARCHAR(50)"];
    } else {
        $results[] = ['status' => 'info', 'msg' => "Kolom pattern_type sudah OK: " . ($colInfo['Type'] ?? 'tidak ditemukan')];
    }
    
    // Step 2: Add pattern_name column if missing
    $nameCol = $pdo->query("SHOW COLUMNS FROM pattern_calculations LIKE 'pattern_name'")->fetch();
    if (!$nameCol) {
        $pdo->exec("ALTER TABLE pattern_calculations ADD COLUMN pattern_name VARCHAR(255) DEFAULT NULL AFTER pattern_type");
        $results[] = ['status' => 'ok', 'msg' => "Kolom pattern_name berhasil ditambahkan"];
    } else {
        $results[] = ['status' => 'info', 'msg' => "Kolom pattern_name sudah ada"];
    }
    
    // Step 3: Fix rows with empty pattern_type by detecting from measurement keys
    $rows = $pdo->query("SELECT id, pattern_type, measurements FROM pattern_calculations WHERE pattern_type = '' OR pattern_type IS NULL")->fetchAll();
    $fixed = 0;
    foreach ($rows as $r) {
        $meas = json_decode($r['measurements'], true);
        if (is_string($meas)) $meas = json_decode($meas, true);
        if (!is_array($meas)) continue;
        
        $keys = array_keys($meas);
        $detectedType = 'badan';
        if (!empty(array_filter($keys, fn($k) => str_starts_with($k, 'r_')))) $detectedType = 'rok';
        elseif (!empty(array_filter($keys, fn($k) => str_starts_with($k, 'l_')))) $detectedType = 'lengan';
        
        $pdo->prepare("UPDATE pattern_calculations SET pattern_type = ? WHERE id = ?")->execute([$detectedType, $r['id']]);
        $fixed++;
    }
    $results[] = ['status' => 'ok', 'msg' => "$fixed baris diperbaiki tipe polanya"];
    
    // Step 4: Verify final state
    $allRows = $pdo->query("SELECT id, user_id, pattern_type, pattern_name, created_at FROM pattern_calculations ORDER BY id DESC LIMIT 20")->fetchAll();
    
} catch (Exception $e) {
    $results[] = ['status' => 'error', 'msg' => "Error: " . $e->getMessage()];
    $allRows = [];
}
?>
<!DOCTYPE html>
<html>
<head><title>Pattern Migration</title>
<style>
    body { font-family: sans-serif; padding: 20px; background: #f8f9fa; }
    .card { background: white; border-radius: 8px; padding: 20px; margin: 16px 0; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
    .ok { color: green; } .info { color: #666; } .error { color: red; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ddd; padding: 8px 12px; text-align: left; }
    th { background: #f0f0f0; }
    a.btn { display: inline-block; margin-top: 16px; padding: 10px 20px; background: #7c3aed; color: white; border-radius: 6px; text-decoration: none; }
</style>
</head>
<body>
<h2>Migration: Perbaiki Tabel pattern_calculations</h2>

<div class="card">
    <h3>Hasil Migrasi</h3>
    <?php foreach ($results as $r): ?>
        <p class="<?= $r['status'] ?>">
            [<?= strtoupper($r['status']) ?>] <?= htmlspecialchars($r['msg']) ?>
        </p>
    <?php endforeach; ?>
</div>

<?php if (!empty($allRows)): ?>
<div class="card">
    <h3>Data Sekarang (<?= count($allRows) ?> baris terakhir)</h3>
    <table>
        <tr><th>ID</th><th>User ID</th><th>Tipe Pola</th><th>Nama Pola</th><th>Tanggal</th></tr>
        <?php foreach ($allRows as $r): ?>
        <tr>
            <td><?= $r['id'] ?></td>
            <td><?= $r['user_id'] ?></td>
            <td><?= htmlspecialchars($r['pattern_type']) ?></td>
            <td><?= htmlspecialchars($r['pattern_name'] ?? '-') ?></td>
            <td><?= $r['created_at'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>

<a href="/MediaBaru/public/pattern/calculator.php" class="btn">Kembali ke Kalkulator Pola</a>

</body>
</html>
