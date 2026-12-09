# Sistem Peminjaman dan Pengembalian Buku Perpustakaan (E-Perpustakaan)

Aplikasi web berbasis **Laravel 11** dan **MySQL** untuk mengelola katalog buku, pengajuan peminjaman oleh anggota, verifikasi sirkulasi oleh pustakawan, serta perhitungan denda keterlambatan secara otomatis.

## Anggota Kelompok
- **Nadiyah Faizah Khalia**
- **Varisya Putri Yatman**
- **Devi Okta Vianti**

---

## Fitur Utama & Peran Pengguna

- **Admin / Pustakawan (`admin`)**
  - Mengelola data kategori dan katalog buku beserta stok tersedia (`available_stock`).
  - Memverifikasi pengajuan peminjaman (`approved` atau `rejected` disertai alasan penolakan).
  - Memproses pengembalian buku, mencatat kondisi buku, serta menghitung denda keterlambatan (`Rp 2.000 / buku / hari`).
- **Anggota Perpustakaan (`member`)**
  - Melihat katalog buku dan ketersediaan stok secara real-time.
  - Mengajukan peminjaman buku (maksimal 3 buku aktif dan akun bebas tunggakan).
  - Membatalkan pengajuan selama status masih `pending` dan memantau riwayat peminjaman.

---

## Cara Menjalankan Project

### Prasyarat
- PHP >= 8.2 & Composer
- MySQL / MariaDB (disarankan menggunakan Laragon atau XAMPP)
- Git

### Langkah Instalasi

1. **Clone Repository & Masuk ke Folder Project**
   ```bash
   git clone [https://github.com/8020240012-Devi/sistem-perpustakaan-laravel.git](https://github.com/8020240012-Devi/sistem-perpustakaan-laravel.git)
   cd sistem-perpustakaan-laravel
   ```

2. **Install Dependensi Laravel**
   ```bash
   composer install
   ```

3. **Salin File Environment & Generate App Key**
   - **Windows CMD / Laragon Terminal:**
     ```cmd
     copy .env.example .env
     php artisan key:generate
     ```
   - **Git Bash / Cmder:**
     ```bash
     cp .env.example .env
     php artisan key:generate
     ```

4. **Konfigurasi Database & Session pada File `.env`**
   Buat database baru bernama `db_perpustakaan` di MySQL/phpMyAdmin, lalu buka file `.env` dan sesuaikan pengaturan berikut:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_perpustakaan
   DB_USERNAME=root
   DB_PASSWORD=

   SESSION_DRIVER=file
   ```

5. **Jalankan Migrasi Tabel & Data Awal (Seeder)**
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Jalankan Server Lokal**
   ```bash
   php artisan serve
   ```
   Buka browser dan akses alamat `http://127.0.0.1:8000`.

---

## Akun Uji Coba (Hasil Seeder)

| Peran | Email | Password | Skenario Pengujian |
| :--- | :--- | :--- | :--- |
| **Admin / Pustakawan** | `admin@perpustakaan.test` | `password123` | Kelola buku, setujui/tolak pinjaman, proses pengembalian |
| **Anggota (Normal)** | `devi@mahasiswa.test` | `password123` | Ajukan pinjaman baru & uji batas maksimal 3 buku |
| **Anggota (Tunggakan)** | `budi.overdue@mahasiswa.test` | `password123` | Uji pemblokiran peminjaman karena status *overdue* |

---

## Catatan Audit & Perbaikan Bug Kode AI

1. **Pencegahan Race Condition pada Stok Buku (`DB::transaction` & `lockForUpdate`)**  
   Kode awal mengurangi `available_stock` tanpa penguncian baris database sehingga berisiko menyebabkan stok minus jika dua permintaan disetujui bersamaan. Diperbaiki menggunakan transaksi database (`DB::transaction`) dan `lockForUpdate()`.
2. **Perhitungan Kuota Maksimal 3 Buku Menyertakan Status `pending`**  
   Validasi awal hanya menghitung pinjaman berstatus `approved`, sehingga anggota dapat mengajukan lebih dari 3 buku sebelum diverifikasi admin. Diperbaiki pada `StoreLoanRequest` dengan menjumlahkan buku pada status `pending`, `approved`, dan `overdue`.
3. **Deteksi Keterlambatan (`overdue`) Berdasarkan `due_date`**  
   Pengecekan awal hanya memeriksa nilai kolom `status = 'overdue'`. Diperbaiki agar sistem juga mendeteksi transaksi `approved` yang tanggal `due_date`-nya sudah melewati hari ini untuk memblokir pinjaman baru.
4. **Konsistensi Pemulihan Stok Saat Pembatalan / Penolakan**  
   Logika awal ikut menambah stok ketika pengajuan ditolak (`rejected`) atau dibatalkan (`cancelled`), padahal stok baru dikurangi saat status berubah menjadi `approved`. Diperbaiki agar penambahan stok hanya terjadi saat pengembalian buku (`returned`).
