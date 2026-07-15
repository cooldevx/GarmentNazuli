<?php
/**
 * API: Delete Pattern Calculation
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/models/PatternCalculation.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$user = currentUser();
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - silakan login kembali']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!isset($data['id']) || !is_numeric($data['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid: ' . json_encode($data)]);
    exit;
}

$id = (int)$data['id'];

// Direct delete with user_id check in SQL for reliability
try {
    $result = Database::delete(
        "DELETE FROM pattern_calculations WHERE id = ? AND user_id = ?",
        [$id, $user['id']]
    );

    if ($result > 0) {
        echo json_encode(['success' => true, 'message' => 'Riwayat berhasil dihapus']);
    } else {
        // Try finding the record to give better error
        $record = PatternCalculation::find($id);
        if (!$record) {
            echo json_encode(['success' => false, 'message' => "Data ID=$id tidak ditemukan di database"]);
        } elseif ($record['user_id'] != $user['id']) {
            echo json_encode(['success' => false, 'message' => "Akses tidak diizinkan"]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Hapus gagal (0 rows affected)']);
        }
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
