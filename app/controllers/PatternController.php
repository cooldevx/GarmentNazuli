<?php
/**
 * PatternController
 */
require_once dirname(__DIR__) . '/config/app.php';
require_once APP_PATH . '/models/PatternCalculation.php';
require_once APP_PATH . '/models/PatternPractice.php';

class PatternController {

    /**
     * Save Pattern Calculation
     */
    public static function saveCalculation() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            return;
        }
        
        $user = currentUser();
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        
        if (!isset($data['pattern_type']) || !isset($data['measurements']) || !isset($data['results'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid data format']);
            return;
        }
        
        $patternType = sanitize($data['pattern_type']);
        $patternName = isset($data['pattern_name']) ? sanitize($data['pattern_name']) : null;
        $measurements = $data['measurements']; // Let the Model encode it
        $results = $data['results']; // Let the Model encode it
        
        if (isset($data['id']) && !empty($data['id'])) {
            $id = (int)$data['id'];
            
            // Check ownership
            $existing = PatternCalculation::find($id);
            if (!$existing || $existing['user_id'] != $user['id']) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized or not found']);
                return;
            }
            
            // Execute update, ignore if 0 rows affected (meaning no changes were made)
            PatternCalculation::update($id, [
                'pattern_type' => $patternType,
                'pattern_name' => $patternName,
                'measurements' => $measurements,
                'results' => $results
            ]);
            $success = true;
        } else {
            $id = PatternCalculation::create([
                'user_id' => $user['id'],
                'pattern_type' => $patternType,
                'pattern_name' => $patternName,
                'measurements' => $measurements,
                'results' => $results
            ]);
            $success = $id ? true : false;
        }
        
        if ($success) {
            echo json_encode(['success' => true, 'message' => 'Perhitungan berhasil disimpan', 'id' => $id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan ke database']);
        }
    }
    
    /**
     * Save Pattern Practice (Canvas drawing)
     */
    public static function savePractice() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            return;
        }
        
        $user = currentUser();
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        
        if (!isset($data['title']) || !isset($data['image_data'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid data format']);
            return;
        }
        
        $title = sanitize($data['title']);
        $patternType = sanitize($data['pattern_type'] ?? 'custom');
        
        // Handle base64 image data
        $imageData = $data['image_data'];
        $imageData = str_replace('data:image/png;base64,', '', $imageData);
        $imageData = str_replace(' ', '+', $imageData);
        $decodedData = base64_decode($imageData);
        
        if ($decodedData === false) {
            echo json_encode(['success' => false, 'message' => 'Invalid image data']);
            return;
        }
        
        $filename = uniqid('pattern_') . '.png';
        $filepath = UPLOAD_PATH . '/patterns/' . $filename;
        
        // Ensure dir exists
        if (!is_dir(UPLOAD_PATH . '/patterns')) {
            mkdir(UPLOAD_PATH . '/patterns', 0755, true);
        }
        
        if (file_put_contents($filepath, $decodedData)) {
            $id = PatternPractice::create([
                'user_id' => $user['id'],
                'title' => $title,
                'pattern_type' => $patternType,
                'file_path' => $filename
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Gambar pola berhasil disimpan', 'id' => $id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file gambar']);
        }
    }
    
    /**
     * Delete Pattern Practice
     */
    public static function deletePractice($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $practice = PatternPractice::find($id);
        if (!$practice) {
            setFlash('danger', 'Gambar tidak ditemukan.');
            redirectBack();
        }
        
        $user = currentUser();
        if ($practice['user_id'] !== $user['id']) {
            setFlash('danger', 'Anda tidak memiliki akses.');
            redirectBack();
        }
        
        if ($practice['file_path'] && file_exists(UPLOAD_PATH . '/patterns/' . $practice['file_path'])) {
            unlink(UPLOAD_PATH . '/patterns/' . $practice['file_path']);
        }
        
        PatternPractice::delete($id);
        
        setFlash('success', 'Gambar pola berhasil dihapus.');
        redirectBack();
    }
}
