<?php
/**
 * AIChatController
 * Simple rule-based chatbot for answering basic questions
 */
require_once dirname(__DIR__) . '/config/app.php';
require_once APP_PATH . '/models/Chatbot.php';
require_once APP_PATH . '/models/Setting.php';

class AIChatController {

    /**
     * Get a response for a user's message
     */
    public static function getResponse() {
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
        
        if (Setting::get('ai_chatbot_enabled', '1') !== '1') {
            echo json_encode(['success' => false, 'message' => 'Asisten AI saat ini sedang dinonaktifkan.']);
            return;
        }
        
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        
        if (!isset($data['message']) || empty(trim($data['message']))) {
            echo json_encode(['success' => false, 'message' => 'Pesan kosong']);
            return;
        }
        
        $userMessage = sanitize(strtolower(trim($data['message'])));
        
        // Log query
        Chatbot::logQuery($user['id'], $data['message']);
        
        // Simple rules engine for predefined responses
        $reply = self::processRules($userMessage, $user);
        
        echo json_encode(['success' => true, 'reply' => $reply]);
    }
    
    /**
     * Process message through rules
     */
    private static function processRules($msg, $user) {
        $rules = [
            '/(halo|hai|hey|hi)/' => "Halo " . $user['name'] . "! Saya Asisten Nazuli. Ada yang bisa saya bantu terkait tata busana hari ini?",
            '/(bantuan|panduan|tolong|cara)/' => "Anda bisa mengakses Panduan Lengkap melalui menu 'Panduan Sistem' di sidebar kiri. Di sana dijelaskan cara menggunakan modul, kuis, dan kanvas pola.",
            '/(modul|materi|belajar)/' => "Modul pembelajaran dapat diakses melalui menu 'Modul Pembelajaran'. Anda bisa membaca materi, melihat gambar, dan mengunduhnya dalam format PDF.",
            '/(video|tutorial|tonton)/' => "Video tutorial menjahit dan membuat pola ada di menu 'Video Tutorial'.",
            '/(kuis|ujian|evaluasi)/' => "Setelah membaca modul, kerjakan Kuis di menu 'Kuis & Evaluasi' untuk menguji pemahaman Anda dan mendapatkan streak belajar!",
            '/(pola|kanvas|hitung|ukuran)/' => "Gunakan 'Kalkulator Pola' untuk menghitung ukuran badan, lalu gunakan 'Latihan Pola' (Kanvas) untuk mempraktekkan menggambar garis pola.",
            '/(streak|api|poin)/' => "Streak adalah tanda seberapa konsisten Anda belajar. Kerjakan kuis setiap hari untuk mempertahankan dan meningkatkan streak Anda!",
            '/(terima kasih|makasih|thanks)/' => "Sama-sama! Jangan ragu bertanya lagi jika butuh bantuan. Selamat belajar menjahit!",
            '/(admin|guru|pengajar|kontak)/' => "Jika Anda butuh bantuan lebih lanjut yang tidak bisa saya jawab, silakan hubungi admin di email: " . Setting::get('contact_email', 'admin@garmentnazuli.com')
        ];
        
        foreach ($rules as $pattern => $response) {
            if (preg_match($pattern, $msg)) {
                return $response;
            }
        }
        
        // Default response if no rules matched
        return "Maaf, saya hanya asisten AI sederhana. Saya kurang mengerti pertanyaan tersebut. Coba tanyakan tentang modul, kuis, pola, atau panduan sistem.";
    }
}
