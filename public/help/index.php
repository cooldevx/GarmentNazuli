<?php
/**
 * System Help / Guidelines
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';

AuthMiddleware::check();

$pageTitle = 'Panduan Sistem';

$extraCss = "
<style>
    .help-section {
        margin-bottom: 30px;
        background: var(--bg-card);
        padding: 24px;
        border-radius: var(--radius-md);
        border: 1px solid var(--border-light);
    }
    .help-title {
        font-size: 18px;
        color: var(--primary-600);
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
        border-bottom: 1px solid var(--border-light);
        padding-bottom: 12px;
    }
    .help-step {
        display: flex;
        gap: 16px;
        margin-bottom: 16px;
    }
    .help-num {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: var(--primary-100);
        color: var(--primary-700);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        flex-shrink: 0;
    }
</style>
";

ob_start();
?>

<div class="mb-4">
    <h2>Panduan Penggunaan Sistem</h2>
    <p class="text-muted m-0">Dokumentasi cara menggunakan fitur-fitur di Garment Nazuli.</p>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr; gap: 24px;">
    <!-- Main Guides -->
    <div>
        <div class="help-section" id="guide-modules">
            <h3 class="help-title"><i class='bx bx-book-open'></i> Menggunakan Modul Pembelajaran</h3>
            <div class="help-step">
                <div class="help-num">1</div>
                <div>Akses menu <strong>Modul Pembelajaran</strong> di sidebar kiri.</div>
            </div>
            <div class="help-step">
                <div class="help-num">2</div>
                <div>Pilih modul yang ingin dipelajari dengan mengklik tombol "Baca Modul".</div>
            </div>
            <div class="help-step">
                <div class="help-num">3</div>
                <div>Untuk menyimpan materi secara offline, klik tombol "Download PDF" di halaman detail modul.</div>
            </div>
        </div>
        
        <div class="help-section" id="guide-quiz">
            <h3 class="help-title"><i class='bx bx-task'></i> Mengerjakan Kuis & Streak</h3>
            <div class="help-step">
                <div class="help-num">1</div>
                <div>Akses menu <strong>Kuis & Evaluasi</strong>.</div>
            </div>
            <div class="help-step">
                <div class="help-num">2</div>
                <div>Pilih kuis yang tersedia. Perhatikan batas waktu yang tertera.</div>
            </div>
            <div class="help-step">
                <div class="help-num">3</div>
                <div>Kerjakan kuis dengan memilih jawaban. Setelah selesai, klik "Kumpulkan". Sistem akan otomatis menampilkan nilai Anda beserta pembahasannya.</div>
            </div>
            <div class="help-step">
                <div class="help-num">4</div>
                <div>Mengerjakan kuis akan menambah <strong>Streak Belajar</strong> Anda (ikon api). Pertahankan streak ini dengan belajar setiap hari!</div>
            </div>
        </div>
        
        <div class="help-section" id="guide-pattern">
            <h3 class="help-title"><i class='bx bx-pen'></i> Kalkulator & Kanvas Pola</h3>
            <div class="help-step">
                <div class="help-num">1</div>
                <div>Akses menu <strong>Kalkulator Pola</strong>. Masukkan ukuran tubuh (dalam cm) untuk menghitung rumus pola standar secara otomatis. Simpan hasilnya.</div>
            </div>
            <div class="help-step">
                <div class="help-num">2</div>
                <div>Buka menu <strong>Latihan Pola</strong> untuk masuk ke mode Kanvas Interaktif.</div>
            </div>
            <div class="help-step">
                <div class="help-num">3</div>
                <div>Gunakan alat Pensil, Garis Lurus, Garis Lengkung, dan Penghapus di toolbar. Ukuran grid adalah 2x2 cm pada ukuran nyata.</div>
            </div>
            <div class="help-step">
                <div class="help-num">4</div>
                <div>Setelah selesai menggambar, klik "Simpan Gambar" untuk menyimpannya ke koleksi pribadi Anda.</div>
            </div>
        </div>
        
        <div class="help-section" id="guide-ai">
            <h3 class="help-title"><i class='bx bx-bot'></i> Asisten AI</h3>
            <p>Di pojok kanan bawah layar terdapat ikon Chat (pesan). Klik ikon tersebut untuk memunculkan panel Asisten AI. Anda dapat mengetik pertanyaan terkait tata busana atau cara penggunaan sistem, dan AI akan memberikan respons cepat.</p>
        </div>
    </div>
    
    <!-- Quick Links -->
    <div>
        <div class="card" style="position: sticky; top: 100px;">
            <div class="card-header">
                <h3>Daftar Isi</h3>
            </div>
            <div class="card-body p-0">
                <ul style="list-style: none; margin: 0; padding: 0;">
                    <li><a href="#guide-modules" class="text-primary" style="display: block; padding: 12px 16px; border-bottom: 1px solid var(--border-light);"><i class='bx bx-chevron-right'></i> Modul Pembelajaran</a></li>
                    <li><a href="#guide-quiz" class="text-primary" style="display: block; padding: 12px 16px; border-bottom: 1px solid var(--border-light);"><i class='bx bx-chevron-right'></i> Kuis & Streak</a></li>
                    <li><a href="#guide-pattern" class="text-primary" style="display: block; padding: 12px 16px; border-bottom: 1px solid var(--border-light);"><i class='bx bx-chevron-right'></i> Kanvas & Kalkulator Pola</a></li>
                    <li><a href="#guide-ai" class="text-primary" style="display: block; padding: 12px 16px;"><i class='bx bx-chevron-right'></i> Asisten AI</a></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include TEMPLATE_PATH . '/layouts/dashboard.php';
?>
