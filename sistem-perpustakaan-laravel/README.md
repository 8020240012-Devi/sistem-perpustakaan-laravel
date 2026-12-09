# Sistem Peminjaman dan Pengembalian Buku Perpustakaan (Laravel + MySQL)

Aplikasi sistem informasi berbasis web untuk mengelola sirkulasi peminjaman dan pengembalian buku perpustakaan, manajemen katalog buku & kategori, validasi aturan bisnis otomatis, serta pencatatan denda keterlambatan.

## Identitas Kelompok
* **Nadiyah Faizah Khalia** (8020240249)
* **Varisya Putri Yatman** (8020240102)
* **Devi Okta Vianti** (8020240012)
* **Mata Kuliah:** Pemrograman Web II
* **Tech Stack:** Laravel 11, Bootstrap 5, MySQL

---

## Fitur Utama & Pembagian Hak Akses

### 1. Admin / Pustakawan (`role: admin`)
* Dashboard ringkasan statistik (total judul buku, stok tersedia, peminjaman aktif, dan peminjaman terlambat).
* Manajemen CRUD **Kategori Buku** dan **Data Buku** (relasi *many-to-many* melalui tabel pivot `book_category`).
* Persetujuan (`approve`) atau penolakan (`reject` + alasan) atas pengajuan peminjaman dari anggota.
* Pemrosesan **Pengembalian Buku** (`return`) beserta pencatatan kondisi fisik buku dan perhitungan denda keterlambatan otomatis.
* Proteksi penghapusan data buku apabila masih memiliki transaksi peminjaman aktif.

### 2. Anggota Perpustakaan (`role: member`)
* Registrasi & Login ke sistem.
* Pencarian dan filter katalog buku berdasarkan judul, penulis, ISBN, atau kategori.
* Pengajuan peminjaman buku (maksimal 3 buku aktif, tidak boleh duplikat judul aktif, dan tidak memiliki peminjaman berstatus `overdue`).
* Pembatalan pengajuan peminjaman selama status masih `pending`.
* Melihat riwayat peminjaman, tanggal jatuh tempo, dan rincian denda.

---

## Struktur Database (6 Tabel Inti)
1. **`users`**: Menyimpan data pengguna (`admin` dan `member`), NIM/NIP, nomor telepon, dan alamat.
2. **`categories`**: Master data kategori buku.
3. **`books`**: Master data buku beserta `total_stock` dan `available_stock`.
4. **`book_category`**: Tabel pivot *many-to-many* antara `books` dan `categories`.
5. **`loans`**: Header transaksi peminjaman (`loan_code`, `user_id`, `approved_by`, `loan_date`, `due_date`, `return_date`, `status`, `fine_amount`).
6. **`loan_details`**: Detail item buku yang dipinjam pada setiap transaksi (`loan_id`, `book_id`, `quantity`, `book_condition_return`).

---

## Cara Menjalankan Project

1. **Buat Project Laravel Baru atau Clone Repository:**
   ```bash
   composer create-project laravel/laravel sistem-perpustakaan
   cd sistem-perpustakaan
   ```
   *(Salin seluruh folder `app/`, `bootstrap/`, `database/`, `resources/`, `routes/`, dan `README.md` dari repository ini ke dalam root project Laravel).*

2. **Konfigurasi Database pada `.env`:**
   Salin `.env.example` menjadi `.env`, lalu sesuaikan koneksi MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_perpustakaan
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Pastikan database `db_perpustakaan` sudah dibuat di MySQL/phpMyAdmin.

3. **Generate Key, Jalankan Migration & Seeder:**
   ```bash
   php artisan key:generate
   php artisan migrate:fresh --seed
   ```

4. **Jalankan Server Lokal:**
   ```bash
   php artisan serve
   ```
   Buka browser dan akses `http://127.0.0.1:8000`.

---

## Akun Uji Coba (Hasil Seeder)

| Peran | Nama | Email | Password | Kondisi Akun (Untuk Pengujian) |
| :--- | :--- | :--- | :--- | :--- |
| **Admin / Pustakawan** | Nadiyah Faizah Khalia | `admin@perpustakaan.test` | `password123` | Akses penuh manajemen katalog & sirkulasi |
| **Admin / Pustakawan** | Varisya Putri Yatman | `pustakawan@perpustakaan.test` | `password123` | Akses penuh manajemen katalog & sirkulasi |
| **Anggota (Normal)** | Devi Okta Vianti | `devi@mahasiswa.test` | `password123` | Akun bersih, siap uji pengajuan pinjam normal |
| **Anggota (Tunggakan)** | Budi Santoso | `budi.overdue@mahasiswa.test` | `password123` | Memiliki 1 peminjaman berstatus `overdue` (untuk uji kasus gagal pemblokiran tunggakan) |

---

## Catatan Audit AI: Bug & Kesalahan Hasil AI yang Diperbaiki Sendiri

Selama pengembangan menggunakan bantuan AI, ditemukan beberapa celah logika dan bug pada kode yang dihasilkan AI. Berikut adalah 4 perbaikan nyata yang kami lakukan:

### 1. Bug Race Condition & Stok Buku Menjadi Minus (`available_stock < 0`)
* **Masalah pada Kode AI:** AI awalnya hanya memeriksa stok menggunakan `if ($book->available_stock > 0)` di luar transaksi database dan langsung melakukan `$book->decrement('available_stock')`. Jika dua pustakawan menyetujui permintaan peminjaman untuk buku terakhir di waktu yang hampir bersamaan, stok buku bisa berubah menjadi `-1`.
* **Perbaikan yang Dilakukan:** Membungkus proses persetujuan peminjaman ke dalam `DB::transaction()` dan mengunci baris data buku menggunakan `Book::where('id', $detail->book_id)->lockForUpdate()->first()` sebelum validasi stok dan pengurangan `available_stock`.

### 2. Bug Validasi Kuota Maksimal 3 Buku Tidak Menghitung Pengajuan `pending`
* **Masalah pada Kode AI:** Pada validasi batas maksimal 3 buku, AI awalnya hanya menghitung buku dengan status `approved` (`where('status', 'approved')`). Akibatnya, anggota dapat mengakali batas kuota dengan mengajukan 5 permintaan peminjaman berstatus `pending` sekaligus.
* **Perbaikan yang Dilakukan:** Memperbarui query penghitungan kuota di `StoreLoanRequest` agar menjumlahkan seluruh item pada transaksi berstatus `['pending', 'approved', 'overdue']` ditambah jumlah buku yang baru diajukan, sehingga totalnya tidak pernah melebihi 3 buku.

### 3. Bug Perhitungan Denda Menghasilkan Nilai Negatif / Terbalik
* **Masalah pada Kode AI:** Pada method pengembalian buku, AI menulis `$daysLate = Carbon::parse($loan->due_date)->diffInDays(now(), false);` tanpa pengecekan apakah tanggal kembali benar-benar melewati `due_date`. Saat buku dikembalikan lebih awal dari tenggat, variabel `$daysLate` bernilai negatif sehingga denda ikut negatif dan mengurangi total denda.
* **Perbaikan yang Dilakukan:** Menambahkan kondisi eksplisit `if ($returnDate->gt($dueDate))` dan menggunakan `$dueDate->diffInDays($returnDate)` yang dipastikan bernilai positif, lalu dikalikan tarif denda `Rp 2.000` per hari per buku.

### 4. Error SQL Integrity Constraint Violation Saat Menghapus Buku
* **Masalah pada Kode AI:** AI membuat fitur hapus buku langsung memanggil `$book->delete()`. Ketika buku yang pernah dipinjam dihapus, aplikasi mengalami *crash* (`SQLSTATE[23000]: Integrity constraint violation: 1451`) karena foreign key `book_id` pada tabel `loan_details` menggunakan `restrict`, serta tidak memeriksa apakah buku sedang dipinjam aktif.
* **Perbaikan yang Dilakukan:** Menambahkan pengecekan di `BookController@destroy` untuk menolak penghapusan jika buku masih memiliki status peminjaman aktif (`pending`, `approved`, `overdue`) atau sudah pernah tercatat dalam riwayat transaksi `loan_details`, serta melepaskan relasi kategori dengan `$book->categories()->detach()` sebelum penghapusan buku baru.

---

## Panduan Urutan Commit Git (Rekomendasi Riwayat Commit Bertahap)
Agar riwayat Git mencerminkan proses pengembangan yang bertahap dan rapi:
1. `chore: initial laravel setup and database configuration`
2. `feat(db): create migrations for users, categories, books, loans, and loan_details`
3. `feat(db): add models with relationships and database seeders`
4. `feat(auth): implement authentication and role-based access control middleware`
5. `feat(catalog): add CRUD for categories and books with form request validation`
6. `feat(circulation): implement loan request, approval, and return with DB transaction`
7. `fix(circulation): resolve stock race condition, pending quota check, and late fine calculation`
8. `docs: complete README with setup guide, test accounts, and AI bug audit notes`
