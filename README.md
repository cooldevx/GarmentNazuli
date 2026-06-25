# Garment Nazuli - LMS Tata Busana Digital

Garment Nazuli adalah aplikasi *Learning Management System* (LMS) interaktif yang dirancang khusus untuk pendidikan Tata Busana. Aplikasi ini dilengkapi dengan materi pembelajaran (Modul), Video Tutorial, Evaluasi (Kuis), sistem *Gamification* (Streak), dan alat praktik menggambar pola interaktif.

## Prasyarat Sistem
- **XAMPP** (dengan PHP versi 7.4 atau lebih tinggi & MySQL)
- Web Browser modern (Chrome, Firefox, Edge, Safari)

---

## 🚀 Bagian 1: Persiapan dan Instalasi Database di XAMPP

1. **Nyalakan XAMPP**
   - Buka aplikasi **XAMPP Control Panel**.
   - Klik tombol **Start** pada modul **Apache** dan **MySQL**.

2. **Buat Database Baru**
   - Buka browser dan akses URL: `http://localhost/phpmyadmin`
   - Pada panel sebelah kiri, klik tulisan **New** (Baru).
   - Pada kolom nama basis data, ketik: **`garment_nazuli`**
   - Klik tombol **Create** (Buat).

3. **Impor Tabel dan Data Awal (Seeding)**
   - Setelah database `garment_nazuli` berhasil dibuat, klik nama database tersebut di panel sebelah kiri.
   - Klik tab **Import** (Impor) di bagian atas halaman.
   - Klik tombol **Choose File** (Pilih File).
   - Cari dan pilih file `garment_nazuli.sql` yang berada di dalam folder proyek Anda (tepatnya di folder `database/garment_nazuli.sql`).
   - *Scroll* ke paling bawah dan klik tombol **Import** atau **Go**.
   - Tunggu hingga proses selesai dan muncul notifikasi sukses berwarna hijau.

4. **Konfigurasi Database Aplikasi**
   - Buka file `app/config/database.php` menggunakan teks editor (misal: VS Code).
   - Pastikan konfigurasinya sudah sesuai dengan *default* XAMPP:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'garment_nazuli');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     ```

5. **Menjalankan Aplikasi**
   - Buka Terminal / Command Prompt.
   - Arahkan ke folder proyek ini (contoh: `cd "d:\! Coolyeah\MediaBaru"`).
   - Jalankan server bawaan PHP dengan perintah:
     ```bash
     php -S localhost:8000
     ```
   - Buka browser dan akses: `http://localhost:8000/public/login.php`

---

## 👨‍💻 Bagian 2: Cara Menggunakan Aplikasi

### Akses Akun
Database bawaan sudah menyertakan 3 jenis akun utama untuk dicoba. Gunakan akun berikut untuk *login*:

1. **Admin**
   - Email: `admin@garmentnazuli.com`
   - Password: `password123`
2. **Guru (Teacher)**
   - Email: `guru@garmentnazuli.com`
   - Password: `password123`
3. **Siswa (Student)**
   - Email: `siswa@garmentnazuli.com`
   - Password: `password123`

---

### Alur Kerja (Workflow) Guru (Teacher)
Jika Anda *login* sebagai **Guru**:
1. **Membuat Modul Materi:**
   - Ke menu **Kelola Modul** -> **Tambah Modul**.
   - Isi judul dan tulis materi di editor *rich-text* yang disediakan. Anda juga bisa menyisipkan gambar.
   - Setelah selesai, klik Simpan & Rilis.
2. **Menambahkan Video Tutorial:**
   - Ke menu **Video Tutorial** -> **Kelola Video**.
   - Masukkan ID YouTube atau *URL embed* untuk menyisipkan video pembelajaran bagi siswa.
3. **Membuat Evaluasi (Kuis):**
   - Ke menu **Kuis & Evaluasi** -> **Kelola Kuis**.
   - Klik **Buat Kuis Baru**, lalu isi judul, batas waktu, dan tautkan dengan modul tertentu.
   - Ketikkan soal dan pilihan jawaban (A, B, C, D). Pilih radio button untuk menandai mana yang benar.
4. **Melihat Laporan Progres Siswa:**
   - Ke menu **Laporan & Riwayat**. Di sini guru bisa memantau rata-rata nilai kelas, siswa yang aktif, dan hasil pengerjaan kuis siswa dari materi yang telah dibuat.

---

### Alur Kerja (Workflow) Siswa (Student)
Jika Anda *login* sebagai **Siswa**:
1. **Membaca Materi Pembelajaran:**
   - Ke menu **Modul Pembelajaran**. Baca modul yang sudah disediakan guru.
   - Klik tombol **Download PDF** jika ingin membacanya secara *offline*.
2. **Menonton Video:**
   - Buka menu **Video Tutorial** untuk melihat praktik tata busana.
3. **Mengerjakan Kuis:**
   - Buka menu **Kuis & Evaluasi**.
   - Pilih kuis dan kerjakan. Kerjakan soal dengan serius sebelum batas waktu (Timer) habis.
   - Setelah di- *submit*, Anda langsung melihat nilai dan pembahasan soal mana yang benar/salah.
   - Semakin sering dan rutin mengerjakan kuis, **Streak Belajar** (ikon 🔥) Anda akan bertambah!
4. **Kalkulator Pola & Kanvas Interaktif:**
   - Buka menu **Pola Tata Busana** -> **Kalkulator Pola**. Masukkan ukuran badan Anda untuk mendapatkan hitungan matematis rumus pola (misal: kerung lengan, lingkar panggul, dll).
   - Setelah ukuran didapatkan, klik tombol **Buka Kanvas Pola** (atau melalui menu samping Latihan Pola).
   - Di atas *Canvas* berbasis HTML5 ini, gunakan *mouse/touch* untuk menggambar garis lurus dan lengkung layaknya di atas kertas pola berskala.
   - Simpan hasil gambaran pola ke dalam Koleksi Pribadi.
5. **Memantau Grafik Aktivitas:**
   - Buka menu **Laporan Belajar**. Di sini ada diagram batang (Chart) waktu belajar Anda dalam 7 hari terakhir.
6. **Berinteraksi dengan AI Asisten Nazuli:**
   - Di sudut kanan bawah layar, ada tombol ungu berikon robot. Klik untuk memunculkan Jendela Asisten AI.
   - Tanyakan panduan tentang cara menggunakan sistem di sana jika Anda kebingungan.

---

### Fitur Lanjutan & Kustomisasi
1. **Dark Mode (Mode Gelap):**
   - Terdapat tombol pergantian mode (ikon bulan/matahari) di panel navigasi atas (*header*). Preferensi Anda akan disimpan secara otomatis.
2. **Pengaturan Profil:**
   - Buka menu **Profil & Pengaturan** (di *dropdown* pojok kanan atas) untuk mengganti nama, *password*, hingga mengganti *avatar*/foto profil.
3. **Pengaturan Sistem (Khusus Admin):**
   - Login menggunakan akun Admin.
   - Buka menu **Pengaturan Aplikasi** untuk mengatur Nama Aplikasi, membuka/menutup Pendaftaran Akun, dan mematikan/menghidupkan fitur AI Asisten.

---

### FAQ / Solusi Masalah
- **File gambar (foto profil / pola) tidak muncul atau gagal diunggah?**
  Pastikan folder `uploads/avatars` dan `uploads/patterns` (di root folder project, **bukan** di dalam `public/`) memiliki izin penulisan (*write permissions*) di OS Anda.
- **Tampilan berantakan saat dibuka pertama kali?**
  Bersihkan *cache browser* Anda (`Ctrl + Shift + R`). Sistem menggunakan beberapa CSS dan JS bawaan yang mungkin mengalami *caching* di *browser*.
- **Database error saat login?**
  Pastikan nama database di file `database.php` dan nama database di *phpMyAdmin* benar-benar sama.

***

**© 2026 Garment Nazuli Development Team**
