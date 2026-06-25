<?php
/**
 * Chatbot Model
 */

class Chatbot {
    
    public static function getHistory($userId, $limit = 50) {
        $sql = "SELECT * FROM chatbot_history WHERE user_id = ? ORDER BY created_at DESC";
        if ($limit) $sql .= " LIMIT " . intval($limit);
        return Database::fetchAll($sql, [$userId]);
    }
    
    public static function saveMessage($userId, $message, $response, $context = null) {
        return Database::insert(
            "INSERT INTO chatbot_history (user_id, message, response, context) VALUES (?, ?, ?, ?)",
            [$userId, $message, $response, $context]
        );
    }
    
    public static function clearHistory($userId) {
        return Database::delete("DELETE FROM chatbot_history WHERE user_id = ?", [$userId]);
    }
    
    /**
     * Generate AI response (rule-based for demo)
     */
    public static function generateResponse($message) {
        $message = strtolower(trim($message));
        
        // Knowledge base responses
        $responses = [
            // Greetings
            ['patterns' => ['halo', 'hai', 'hi', 'selamat', 'pagi', 'siang', 'sore', 'malam'],
             'response' => 'Halo! 👋 Selamat datang di Garment Nazuli. Saya adalah asisten AI yang siap membantu Anda memahami materi tata busana. Silakan tanyakan apa saja tentang tata busana, pola, menjahit, atau cara menggunakan platform ini!'],
            
            // Pattern questions
            ['patterns' => ['pola dasar', 'buat pola', 'membuat pola', 'pola badan'],
             'response' => '📐 **Membuat Pola Dasar Badan:**
             
1. **Persiapan**: Siapkan kertas pola, pensil 2B, penggaris pola, dan pita ukur
2. **Ambil ukuran**: Lingkar badan, lingkar pinggang, panjang muka, lebar muka, panjang punggung, lebar punggung, panjang bahu
3. **Gambar pola depan**: Mulai dari garis tengah muka, tentukan garis bahu dan pinggang
4. **Gambar pola belakang**: Serupa dengan depan namun dengan penyesuaian

💡 **Tips**: Gunakan fitur Kalkulator Pola di menu untuk menghitung pola secara otomatis!'],
            
            // Measurement
            ['patterns' => ['ukuran', 'mengukur', 'ukur badan', 'cara ukur', 'lingkar badan', 'lingkar pinggang'],
             'response' => '📏 **Cara Mengambil Ukuran Badan:**

• **Lingkar Badan (LB)**: Melingkar pada bagian dada terbesar
• **Lingkar Pinggang (LP)**: Melingkar pada bagian pinggang terkecil  
• **Lingkar Panggul (LPa)**: Melingkar pada bagian panggul terbesar
• **Panjang Muka (PM)**: Dari lekuk leher depan sampai pinggang
• **Panjang Punggung (PP)**: Dari tulang leher belakang sampai pinggang

💡 **Tips**: Pastikan orang yang diukur berdiri tegak dan menggunakan pakaian tipis!'],
            
            // Sewing techniques
            ['patterns' => ['jahit', 'menjahit', 'tusuk', 'mesin jahit', 'teknik jahit'],
             'response' => '🧵 **Teknik Menjahit Dasar:**

• **Tusuk Jelujur**: Untuk menyatukan kain sementara sebelum dijahit mesin
• **Tusuk Tikam Jejak**: Jahitan tangan yang kuat, mirip jahitan mesin
• **Tusuk Feston**: Untuk menyelesaikan tepi kain agar tidak bertiras
• **Tusuk Flanel**: Untuk kelim dan sambungan yang rata

🔧 **Tips Mesin Jahit**: Selalu tes jahitan pada kain perca terlebih dahulu sebelum menjahit bahan utama!'],
            
            // Fabric/textile
            ['patterns' => ['kain', 'tekstil', 'bahan', 'jenis kain', 'katun', 'sutra'],
             'response' => '🧶 **Jenis-Jenis Kain untuk Busana:**

• **Katun**: Nyaman, mudah dirawat, cocok untuk busana sehari-hari
• **Sutra**: Mewah dan lembut, cocok untuk busana formal
• **Sifon**: Transparan dan ringan, cocok untuk blus dan gaun
• **Linen**: Adem dan kuat, cocok untuk busana kasual
• **Polyester**: Tahan kusut dan awet, sering dicampur dengan serat lain

💡 **Tips**: Perhatikan arah serat kain saat meletakkan pola!'],
            
            // Skirt/rok
            ['patterns' => ['rok', 'skirt', 'pola rok', 'jenis rok'],
             'response' => '👗 **Jenis-Jenis Rok dan Polanya:**

• **Rok Lurus (Straight)**: Mengikuti bentuk tubuh, formal
• **Rok A-Line**: Melebar ke bawah membentuk huruf A
• **Rok Lingkar (Circle)**: Volume penuh, feminin
• **Rok Span**: Ketat dan pas di badan
• **Rok Lipit**: Memiliki lipatan-lipatan dekoratif

Gunakan fitur Kalkulator Pola untuk menghitung pola rok secara otomatis!'],
            
            // How to use platform
            ['patterns' => ['cara pakai', 'panduan', 'tutorial', 'bagaimana', 'cara menggunakan', 'fitur'],
             'response' => '📖 **Panduan Menggunakan Garment Nazuli:**

1. **Modul**: Buka menu Modul untuk membaca materi pembelajaran
2. **Video Tutorial**: Tonton video yang terkait dengan setiap modul
3. **Kalkulator Pola**: Hitung pola busana otomatis di menu Pola
4. **Latihan Pola**: Praktikkan menggambar pola di canvas interaktif
5. **Kuis**: Uji pemahaman Anda dengan mengerjakan kuis
6. **Laporan**: Lihat progres belajar Anda di menu Laporan

Kunjungi menu **Panduan** untuk tutorial lengkap!'],
            
            // Kupnat/dart
            ['patterns' => ['kupnat', 'dart', 'lipit'],
             'response' => '✂️ **Kupnat (Dart) pada Busana:**

Kupnat adalah lipatan pada kain yang dijahit untuk membentuk lekuk tubuh.

**Jenis Kupnat:**
• **Kupnat Pinggang**: Membentuk lekuk pinggang
• **Kupnat Dada**: Membentuk lekuk dada pada busana wanita
• **Kupnat Siku**: Pada lengan untuk membentuk siku

**Rumus Kupnat Depan**: 
Lebar = (LB/4 + 1) - (LP/4 + 1 + kupnat samping)
Panjang = PM - 5 cm'],
            
            // Help
            ['patterns' => ['bantuan', 'help', 'tolong', 'bingung', 'tidak mengerti', 'kesulitan'],
             'response' => '🤝 **Saya siap membantu!**

Anda bisa bertanya tentang:
• 📐 Cara membuat pola busana
• 📏 Teknik mengambil ukuran badan
• 🧵 Teknik menjahit
• 🧶 Jenis-jenis kain dan bahan
• 👗 Desain busana
• 📖 Cara menggunakan platform ini

Cukup ketik pertanyaan Anda dan saya akan menjawabnya! 😊'],
        ];
        
        // Find matching response
        foreach ($responses as $item) {
            foreach ($item['patterns'] as $pattern) {
                if (strpos($message, $pattern) !== false) {
                    return $item['response'];
                }
            }
        }
        
        // Default response
        return '🤔 Maaf, saya belum bisa menjawab pertanyaan tersebut dengan tepat. 

Berikut topik yang bisa saya bantu:
• Pola busana (badan atas, rok, lengan, celana)
• Teknik mengambil ukuran badan
• Teknik menjahit dasar
• Jenis kain dan tekstil  
• Penggunaan platform Garment Nazuli

Silakan coba tanyakan dengan kata kunci yang lebih spesifik! 😊';
    }
}
