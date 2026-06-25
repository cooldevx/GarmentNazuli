-- ============================================
-- GARMENT NAZULI - Seed Data
-- ============================================
USE `garment_nazuli`;

-- ============================================
-- SEED USERS (password: password123)
-- ============================================
INSERT INTO `users` (`name`, `email`, `password`, `role`, `is_active`) VALUES
('Administrator', 'admin@garmentnazuli.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('Ibu Sari Dewi', 'guru@garmentnazuli.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 1),
('Rina Maharani', 'siswa@garmentnazuli.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1),
('Dina Pratiwi', 'dina@garmentnazuli.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1),
('Ayu Lestari', 'ayu@garmentnazuli.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1);

-- ============================================
-- SEED MODULES
-- ============================================
INSERT INTO `modules` (`title`, `slug`, `description`, `content`, `category`, `difficulty`, `teacher_id`, `order_num`, `is_published`) VALUES
('Pengenalan Dasar Tata Busana', 'pengenalan-dasar-tata-busana', 
'Modul pengenalan dasar-dasar tata busana meliputi pengertian, sejarah, dan perkembangan mode.', 
'<h2>Pengertian Tata Busana</h2>
<p>Tata busana adalah seni dan ilmu yang mempelajari tentang cara merancang, membuat, dan menata pakaian. Dalam konteks pendidikan, tata busana mencakup berbagai aspek mulai dari desain, pemilihan bahan, teknik menjahit, hingga finishing.</p>

<h3>Sejarah Singkat Tata Busana di Indonesia</h3>
<p>Perkembangan tata busana di Indonesia sangat dipengaruhi oleh kebudayaan lokal dan pengaruh dari luar. Dari batik tradisional hingga mode modern, Indonesia memiliki warisan tekstil yang kaya.</p>

<h3>Komponen Utama Tata Busana</h3>
<ul>
<li><strong>Desain Busana</strong> - Merancang bentuk dan model pakaian</li>
<li><strong>Teknologi Busana</strong> - Teknik pembuatan pakaian</li>
<li><strong>Tekstil</strong> - Pengetahuan tentang kain dan bahan</li>
<li><strong>Pola Busana</strong> - Membuat pola sebagai panduan memotong kain</li>
</ul>

<h3>Alat dan Bahan yang Dibutuhkan</h3>
<p>Untuk memulai belajar tata busana, Anda membutuhkan: pita ukur, penggaris pola, gunting kain, jarum, benang, mesin jahit, dan kain praktek.</p>', 
'dasar', 'beginner', 2, 1, 1),

('Teknik Mengambil Ukuran Badan', 'teknik-mengambil-ukuran-badan',
'Pelajari cara mengambil ukuran tubuh yang benar untuk membuat pola busana yang pas.',
'<h2>Teknik Mengambil Ukuran Badan</h2>
<p>Mengambil ukuran badan adalah langkah pertama dan paling penting dalam membuat pola busana. Ukuran yang tepat akan menghasilkan busana yang pas dan nyaman.</p>

<h3>Persiapan Sebelum Mengukur</h3>
<ul>
<li>Gunakan pita ukur yang tidak melar</li>
<li>Orang yang diukur berdiri tegak dengan posisi rileks</li>
<li>Gunakan pakaian tipis saat diukur</li>
<li>Ikatkan tali/pita pada bagian pinggang</li>
</ul>

<h3>Titik-Titik Ukuran Penting</h3>
<ol>
<li><strong>Lingkar Badan (LB)</strong> - Diukur melingkar pada bagian badan terbesar</li>
<li><strong>Lingkar Pinggang (LP)</strong> - Diukur melingkar pada bagian pinggang terkecil</li>
<li><strong>Lingkar Panggul (LPa)</strong> - Diukur melingkar pada bagian panggul terbesar</li>
<li><strong>Panjang Muka (PM)</strong> - Dari lekuk leher depan sampai pinggang</li>
<li><strong>Lebar Muka (LeM)</strong> - Antara kedua batas lengan bagian depan</li>
<li><strong>Panjang Punggung (PP)</strong> - Dari tulang leher belakang sampai pinggang</li>
<li><strong>Lebar Punggung (LeP)</strong> - Antara kedua batas lengan bagian belakang</li>
<li><strong>Panjang Bahu (PBh)</strong> - Dari batas leher sampai ujung bahu</li>
<li><strong>Lingkar Leher (LLh)</strong> - Melingkar pada pangkal leher</li>
</ol>', 
'dasar', 'beginner', 2, 2, 1),

('Pola Dasar Badan Atas (Bodice)', 'pola-dasar-badan-atas',
'Membuat pola dasar badan atas wanita dengan metode konstruksi pola.',
'<h2>Pola Dasar Badan Atas Wanita</h2>
<p>Pola dasar badan atas (bodice) merupakan fondasi dari sebagian besar pola busana wanita. Menguasai pola dasar ini sangat penting sebelum melangkah ke pola yang lebih kompleks.</p>

<h3>Ukuran yang Diperlukan</h3>
<ul>
<li>Lingkar Badan (LB)</li>
<li>Lingkar Pinggang (LP)</li>
<li>Panjang Muka (PM)</li>
<li>Lebar Muka (LeM)</li>
<li>Panjang Punggung (PP)</li>
<li>Lebar Punggung (LeP)</li>
<li>Panjang Bahu (PBh)</li>
<li>Lingkar Leher (LLh)</li>
</ul>

<h3>Langkah Pembuatan Pola Bagian Depan</h3>
<p>1. Buat garis vertikal = Panjang Muka + 1.5 cm</p>
<p>2. Dari titik atas, buat garis horizontal = 1/4 Lingkar Badan + 1 cm</p>
<p>3. Tentukan titik pinggang dan badan</p>
<p>4. Buat garis leher depan: turun 1/6 LLh + 0.5 cm, ke samping 1/6 LLh + 0.5 cm</p>
<p>5. Buat kupnat depan: 3 cm dari tengah muka, panjang kupnat = PM - 5 cm</p>', 
'pola', 'intermediate', 2, 3, 1),

('Pola Dasar Rok', 'pola-dasar-rok',
'Teknik membuat pola dasar rok dengan berbagai model.',
'<h2>Pola Dasar Rok</h2>
<p>Rok merupakan salah satu busana bawahan yang paling umum. Pola dasar rok menjadi fondasi untuk berbagai model rok mulai dari rok lurus, rok A-line, hingga rok lingkar.</p>

<h3>Jenis-Jenis Rok</h3>
<ul>
<li><strong>Rok Lurus (Straight Skirt)</strong> - Model dasar yang mengikuti bentuk tubuh</li>
<li><strong>Rok A-Line</strong> - Melebar ke bawah membentuk huruf A</li>
<li><strong>Rok Lingkar (Circle Skirt)</strong> - Rok dengan volume penuh</li>
<li><strong>Rok Span</strong> - Rok ketat yang pas di badan</li>
</ul>

<h3>Ukuran yang Diperlukan</h3>
<ul>
<li>Lingkar Pinggang (LP)</li>
<li>Lingkar Panggul (LPa)</li>
<li>Tinggi Panggul (TPa)</li>
<li>Panjang Rok (PR)</li>
</ul>',
'pola', 'intermediate', 2, 4, 1),

('Teknik Menjahit Dasar', 'teknik-menjahit-dasar',
'Mempelajari berbagai teknik menjahit dasar yang wajib dikuasai.',
'<h2>Teknik Menjahit Dasar</h2>
<p>Menguasai teknik menjahit dasar adalah kunci keberhasilan dalam membuat busana. Berikut adalah teknik-teknik dasar yang harus dikuasai.</p>

<h3>Jenis Tusuk Dasar</h3>
<ul>
<li><strong>Tusuk Jelujur</strong> - Tusuk dasar untuk menyatukan kain sementara</li>
<li><strong>Tusuk Tikam Jejak</strong> - Tusuk kuat untuk jahitan tangan</li>
<li><strong>Tusuk Feston</strong> - Untuk penyelesaian tepi kain</li>
<li><strong>Tusuk Flanel</strong> - Untuk kelim dan sambungan</li>
</ul>

<h3>Penggunaan Mesin Jahit</h3>
<p>Pelajari cara mengoperasikan mesin jahit dengan benar: memasang jarum, mengisi benang, mengatur tegangan benang, dan mengenal berbagai jenis sepatu mesin jahit.</p>',
'menjahit', 'beginner', 2, 5, 1);

-- ============================================
-- SEED VIDEO TUTORIALS
-- ============================================
INSERT INTO `video_tutorials` (`module_id`, `title`, `description`, `video_url`, `video_type`, `materials`, `tools_needed`, `pattern_recommendation`, `order_num`) VALUES
(1, 'Pengenalan Dunia Tata Busana', 'Video pengenalan tentang dunia tata busana dan fashion design untuk pemula.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'youtube', 'Buku catatan, alat tulis', 'Tidak ada alat khusus', 'Belum diperlukan pola', 1),
(2, 'Cara Mengambil Ukuran Badan yang Benar', 'Tutorial lengkap cara mengambil ukuran badan untuk membuat pola busana.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'youtube', 'Pita ukur, tali/pita pengikat pinggang, buku catatan', 'Pita ukur minimal 150 cm, alat tulis', 'Pola dasar badan atas dan rok', 1),
(3, 'Membuat Pola Dasar Badan Atas', 'Langkah demi langkah membuat pola dasar badan atas wanita dengan metode konstruksi.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'youtube', 'Kertas pola, pensil, penghapus, penggaris pola, kertas karbon', 'Penggaris pola L, penggaris lengkung, pensil 2B, penghapus', 'Pola dasar badan atas sistem So-En atau Meyneke', 1),
(4, 'Tutorial Membuat Pola Rok Dasar', 'Cara membuat pola dasar rok lurus dan variasi rok A-line.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'youtube', 'Kertas pola, pensil 2B, penggaris pola', 'Penggaris pola, penggaris lengkung panggul, pensil, penghapus', 'Pola rok lurus dan rok A-line', 1),
(5, 'Teknik Menjahit Dasar untuk Pemula', 'Video tutorial teknik menjahit tangan dan mesin untuk pemula.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'youtube', 'Kain polos, benang jahit, jarum tangan, jarum mesin', 'Mesin jahit, gunting kain, gunting benang, jarum pentul', 'Tidak diperlukan pola khusus', 1);

-- ============================================
-- SEED QUIZZES
-- ============================================
INSERT INTO `quizzes` (`module_id`, `title`, `description`, `teacher_id`, `time_limit`, `passing_score`, `is_active`) VALUES
(1, 'Kuis Pengenalan Tata Busana', 'Uji pemahaman Anda tentang dasar-dasar tata busana.', 2, 15, 70, 1),
(2, 'Kuis Teknik Mengambil Ukuran', 'Kuis tentang cara mengambil ukuran badan yang benar.', 2, 20, 70, 1),
(3, 'Kuis Pola Dasar Badan Atas', 'Uji pengetahuan Anda tentang pola dasar badan atas.', 2, 25, 70, 1);

-- ============================================
-- SEED QUESTIONS
-- ============================================
INSERT INTO `questions` (`quiz_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_answer`, `explanation`, `points`, `order_num`) VALUES
-- Quiz 1 Questions
(1, 'Apa yang dimaksud dengan tata busana?', 
'Seni memasak makanan', 
'Seni dan ilmu merancang, membuat, dan menata pakaian', 
'Seni melukis di atas kain', 
'Seni mendekorasi ruangan', 
'B', 'Tata busana adalah seni dan ilmu yang mempelajari tentang cara merancang, membuat, dan menata pakaian.', 10, 1),

(1, 'Manakah yang BUKAN komponen utama tata busana?', 
'Desain Busana', 
'Teknologi Busana', 
'Teknik Otomotif', 
'Pola Busana', 
'C', 'Komponen utama tata busana meliputi Desain Busana, Teknologi Busana, Tekstil, dan Pola Busana.', 10, 2),

(1, 'Alat apa yang digunakan untuk mengukur badan?', 
'Penggaris besi', 
'Meteran gulung', 
'Pita ukur', 
'Timbangan', 
'C', 'Pita ukur adalah alat utama untuk mengambil ukuran badan karena fleksibel dan dapat mengikuti lekuk tubuh.', 10, 3),

(1, 'Apa fungsi dari pola busana?', 
'Untuk menghias kain', 
'Sebagai panduan memotong kain', 
'Untuk mewarnai kain', 
'Untuk mengeringkan kain', 
'B', 'Pola busana berfungsi sebagai panduan untuk memotong kain sesuai dengan desain yang diinginkan.', 10, 4),

(1, 'Bahan utama dalam pembuatan busana adalah...', 
'Kertas', 
'Plastik', 
'Kain/Tekstil', 
'Kayu', 
'C', 'Kain atau tekstil adalah bahan utama dalam pembuatan busana.', 10, 5),

-- Quiz 2 Questions
(2, 'Lingkar Badan diukur pada bagian...', 
'Bagian badan terkecil', 
'Bagian badan terbesar', 
'Bagian pinggang', 
'Bagian panggul', 
'B', 'Lingkar Badan diukur melingkar pada bagian badan yang paling besar (dada).', 10, 1),

(2, 'Posisi yang benar saat mengambil ukuran badan adalah...', 
'Duduk di kursi', 
'Berdiri tegak dengan posisi rileks', 
'Berbaring di lantai', 
'Membungkuk ke depan', 
'B', 'Orang yang diukur harus berdiri tegak dengan posisi rileks agar ukuran akurat.', 10, 2),

(2, 'Panjang Punggung diukur dari...', 
'Bahu sampai pinggang', 
'Leher depan sampai pinggang', 
'Tulang leher belakang sampai pinggang', 
'Pinggang sampai panggul', 
'C', 'Panjang Punggung diukur dari tulang leher belakang (vertebra) sampai batas pinggang.', 10, 3),

(2, 'Mengapa perlu mengikatkan tali pada pinggang saat mengukur?', 
'Untuk hiasan', 
'Sebagai penanda batas pinggang yang tepat', 
'Untuk mengencangkan baju', 
'Tidak ada alasan khusus', 
'B', 'Tali pengikat pada pinggang berfungsi sebagai penanda batas pinggang yang tepat sehingga pengukuran konsisten.', 10, 4),

(2, 'Tinggi Panggul diukur dari pinggang sampai...', 
'Lutut', 
'Bagian panggul terbesar', 
'Mata kaki', 
'Ujung kaki', 
'B', 'Tinggi Panggul diukur dari batas pinggang ke bawah sampai bagian panggul yang paling besar.', 10, 5),

-- Quiz 3 Questions
(3, 'Rumus lebar kerung lengan pada pola badan atas adalah...', 
'1/2 Lingkar Badan', 
'1/4 Lingkar Badan + 1 cm', 
'1/3 Lingkar Badan', 
'1/6 Lingkar Badan', 
'B', 'Lebar pola badan depan maupun belakang menggunakan rumus 1/4 Lingkar Badan + 1 cm.', 10, 1),

(3, 'Kupnat pada pola badan depan berfungsi untuk...', 
'Hiasan semata', 
'Membentuk lekuk badan bagian dada', 
'Menambah lebar kain', 
'Memperpanjang pola', 
'B', 'Kupnat pada pola badan depan berfungsi untuk membentuk lekuk badan terutama di bagian dada agar busana pas di badan.', 10, 2),

(3, 'Rumus untuk menentukan panjang garis leher depan adalah...', 
'1/4 Lingkar Leher + 1 cm', 
'1/6 Lingkar Leher + 0.5 cm', 
'1/2 Lingkar Leher', 
'1/8 Lingkar Leher + 2 cm', 
'B', 'Garis leher depan menggunakan rumus 1/6 Lingkar Leher + 0.5 cm untuk lebar dan kedalaman.', 10, 3),

(3, 'Apa perbedaan utama pola badan depan dan belakang?', 
'Tidak ada perbedaan', 
'Pola depan lebih panjang karena ada tambahan untuk dada', 
'Pola belakang lebih lebar', 
'Pola depan tidak ada kupnat', 
'B', 'Pola badan depan biasanya lebih panjang karena harus mengakomodasi bentuk dada.', 10, 4),

(3, 'Garis bahu pada pola badan memiliki kemiringan sekitar...', 
'Sejajar horizontal', 
'3-5 cm turun dari titik leher ke ujung bahu', 
'Tegak lurus vertikal', 
'10 cm turun', 
'B', 'Garis bahu pada pola memiliki kemiringan alami sekitar 3-5 cm dari titik batas leher ke ujung bahu.', 10, 5);

-- ============================================
-- SEED TIPS
-- ============================================
INSERT INTO `tips` (`content`, `category`, `is_active`) VALUES
('Selalu mulai dengan mengambil ukuran badan yang akurat. Ukuran yang tepat adalah kunci keberhasilan membuat busana!', 'belajar', 1),
('Gunakan pensil 2B saat membuat pola agar mudah dihapus dan diperbaiki.', 'pola', 1),
('Sebelum memotong kain, pastikan pola sudah dicek ulang semua ukurannya.', 'menjahit', 1),
('Latihan membuat pola secara rutin akan meningkatkan keterampilan Anda secara signifikan!', 'pola', 1),
('Simpan catatan ukuran badan Anda sendiri sebagai bahan latihan membuat pola.', 'belajar', 1),
('Saat menjahit, selalu tes jahitan pada kain perca terlebih dahulu.', 'menjahit', 1),
('Pelajari karakteristik berbagai jenis kain sebelum memilih bahan untuk busana Anda.', 'belajar', 1),
('Gunakan jarum pentul untuk menyematkan pola pada kain sebelum dipotong.', 'menjahit', 1),
('Istirahat sejenak setiap 30 menit saat belajar untuk menjaga konsentrasi optimal.', 'umum', 1),
('Bergabunglah dengan teman-teman untuk belajar bersama dan saling berbagi pengetahuan!', 'umum', 1),
('Perhatikan arah serat kain saat meletakkan pola. Ini mempengaruhi jatuhnya busana.', 'menjahit', 1),
('Kuis adalah cara terbaik untuk menguji pemahaman Anda. Kerjakan dengan teliti!', 'kuis', 1),
('Membuat sketsa desain sebelum membuat pola akan mempermudah proses pembuatan busana.', 'pola', 1),
('Jangan takut membuat kesalahan saat belajar. Setiap kesalahan adalah pelajaran berharga!', 'umum', 1),
('Tambahkan kampuh (seam allowance) 1.5-2 cm saat memotong kain berdasarkan pola.', 'pola', 1);

-- ============================================
-- SEED DEFAULT SETTINGS
-- ============================================
INSERT INTO `settings` (`user_id`, `setting_key`, `setting_value`) VALUES
(NULL, 'site_name', 'Garment Nazuli'),
(NULL, 'site_description', 'Media Pembelajaran Tata Busana Interaktif'),
(NULL, 'site_email', 'info@garmentnazuli.com'),
(NULL, 'maintenance_mode', '0'),
(NULL, 'allow_registration', '1'),
(NULL, 'default_role', 'student'),
(NULL, 'items_per_page', '12'),
(NULL, 'enable_notifications', '1'),
(NULL, 'enable_chatbot', '1');
