# Fitur Kuis - Garment Nazuli LMS

## Gambaran Umum

Fitur kuis dapat diakses **hanya oleh siswa** untuk mengerjakan evaluasi
pembelajaran. **Admin dan Guru** memiliki hak akses yang sama sebagai
**CRUD (Create, Read, Update, Delete)** terhadap seluruh data kuis.

## Role

### Admin & Guru (CRUD)

-   Membuat kuis baru.
-   Mengubah judul, deskripsi, dan waktu pengerjaan.
-   Menambah, mengubah, menghapus soal.
-   Mengatur skor setiap soal.
-   Menentukan jawaban benar.
-   Menambahkan media (gambar/video).
-   Melihat hasil seluruh siswa.
-   Menghapus hasil jika diperlukan.
-   Mengaktifkan/menonaktifkan kuis.
-   mendownload file excel untuk rekapan nilai per 1 kuis yang dibuat

### Siswa

-   Melihat daftar kuis.
-   Mengerjakan kuis.
-   Melihat skor setelah selesai.
-   Melihat riwayat nilai.
-   Melihat streak belajar.
-   Tidak dapat mengakses AI Chatbot saat kuis berlangsung.

## Tipe Soal

### 1. Multiple Choice

-   Satu jawaban benar.
-   Feedback instan setelah submit.

### 2. Multi Select

-   Lebih dari satu jawaban benar.
-   Skor parsial dapat diaktifkan.

### 3. True or False

-   Pernyataan Benar/Salah.

### 4. Drag and Drop

-   Menyeret label ke area yang sesuai.
-   Cocok untuk bagian pola busana.

### 5. Dropdown

-   Memilih jawaban dari daftar.

### 6. Categorize

-   Mengelompokkan item ke kategori yang benar.

### 7. Match

-   Mencocokkan dua kolom, misalnya alat dengan fungsi.
-   Mencocokan gambar sesuai dengan pilihan pertanyaan atau jawaban

## Fitur Interaktif

-   Responsive desktop, tablet, mobile.
-   Progress bar.
-   Timer opsional.
-   Navigasi soal sebelumnya/berikutnya.
-   Autosave jawaban.
-   Konfirmasi sebelum submit.
-   Animasi transisi halus.
-   Review jawaban sebelum submit.

## Penilaian

-   Nilai otomatis.
-   Rekap benar/salah.
-   Nilai akhir.
-   Riwayat pengerjaan.
-   Streak harian.
-   Statistik perkembangan.

## Tampilan Hasil

-   Total nilai.
-   Persentase.
-   Jawaban benar dan salah.
-   Waktu pengerjaan.
-   Riwayat kuis.
-   Rekomendasi modul yang perlu dipelajari kembali.

## Teknologi

-   PHP 8
-   MySQL
-   Tailwind CSS
-   Alpine.js
-   SortableJS (drag & drop)
-   Chart.js
-   SweetAlert2
