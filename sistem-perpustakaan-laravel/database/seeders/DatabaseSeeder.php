<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Users (Admin / Pustakawan & Anggota Perpustakaan)
        $admin1 = User::create([
            'name' => 'Nadiyah Faizah Khalia',
            'nim_nip' => '19980101202401',
            'email' => 'admin@perpustakaan.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'phone' => '081234567801',
            'address' => 'Ruang Layanan Sirkulasi Perpustakaan Pusat',
        ]);

        $admin2 = User::create([
            'name' => 'Varisya Putri Yatman',
            'nim_nip' => '19990202202402',
            'email' => 'pustakawan@perpustakaan.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'phone' => '081234567802',
            'address' => 'Ruang Pengolahan Bahan Pustaka',
        ]);

        $member1 = User::create([
            'name' => 'Devi Okta Vianti',
            'nim_nip' => '8020240012',
            'email' => 'devi@mahasiswa.test',
            'password' => Hash::make('password123'),
            'role' => 'member',
            'phone' => '081234567803',
            'address' => 'Jl. Pendidikan No. 12, Kota Jambi',
        ]);

        $memberOverdue = User::create([
            'name' => 'Budi Santoso',
            'nim_nip' => '8020240999',
            'email' => 'budi.overdue@mahasiswa.test',
            'password' => Hash::make('password123'),
            'role' => 'member',
            'phone' => '081234567804',
            'address' => 'Jl. Melati No. 45, Kota Jambi',
        ]);

        // 2. Seed Categories
        $catData = [
            ['name' => 'Pemrograman & Web', 'description' => 'Buku pengembangan aplikasi web, backend, dan frontend'],
            ['name' => 'Basis Data', 'description' => 'Perancangan database relasional, SQL, dan optimasi query'],
            ['name' => 'Rekayasa Perangkat Lunak', 'description' => 'Analisis sistem, arsitektur perangkat lunak, dan pengujian'],
            ['name' => 'Jaringan Komputer', 'description' => 'Infrastruktur jaringan, keamanan siber, dan administrasi server'],
            ['name' => 'Algoritma & Struktur Data', 'description' => 'Logika pemrograman, kompleksitas algoritma, dan struktur data'],
        ];

        $categories = [];
        foreach ($catData as $item) {
            $categories[$item['name']] = Category::create([
                'name' => $item['name'],
                'slug' => Str::slug($item['name']),
                'description' => $item['description'],
            ]);
        }

        // 3. Seed Books + Attach Many-to-Many Categories
        $book1 = Book::create([
            'isbn' => '978-602-001-101-1',
            'title' => 'Mastering Laravel 11 & Arsitektur MVC Modern',
            'author' => 'Rizky Pratama, M.Kom.',
            'publisher' => 'Informatika Nusantara',
            'publication_year' => 2025,
            'total_stock' => 5,
            'available_stock' => 4,
            'shelf_location' => 'RAK-TI-01',
        ]);
        $book1->categories()->attach([
            $categories['Pemrograman & Web']->id,
            $categories['Rekayasa Perangkat Lunak']->id,
        ]);

        $book2 = Book::create([
            'isbn' => '978-602-001-102-8',
            'title' => 'Perancangan Basis Data Relasional & MySQL',
            'author' => 'Dr. Hendra Wijaya',
            'publisher' => 'Pustaka Akademika',
            'publication_year' => 2024,
            'total_stock' => 4,
            'available_stock' => 4,
            'shelf_location' => 'RAK-DB-02',
        ]);
        $book2->categories()->attach([
            $categories['Basis Data']->id,
            $categories['Pemrograman & Web']->id,
        ]);

        $book3 = Book::create([
            'isbn' => '978-602-001-103-5',
            'title' => 'Clean Code & Software Architecture',
            'author' => 'Robert C. Martin',
            'publisher' => 'Prentice Hall',
            'publication_year' => 2023,
            'total_stock' => 3,
            'available_stock' => 3,
            'shelf_location' => 'RAK-RPL-01',
        ]);
        $book3->categories()->attach([
            $categories['Rekayasa Perangkat Lunak']->id,
        ]);

        $book4 = Book::create([
            'isbn' => '978-602-001-104-2',
            'title' => 'Algoritma Pemrograman & Struktur Data Lanjut',
            'author' => 'Siti Aminah, M.T.',
            'publisher' => 'Graha Ilmu',
            'publication_year' => 2024,
            'total_stock' => 1,
            'available_stock' => 0, // Sengaja 0 untuk menguji edge case stok habis!
            'shelf_location' => 'RAK-ALG-03',
        ]);
        $book4->categories()->attach([
            $categories['Algoritma & Struktur Data']->id,
        ]);

        $book5 = Book::create([
            'isbn' => '978-602-001-105-9',
            'title' => 'Keamanan Aplikasi Web & Sistem Jaringan',
            'author' => 'Fajar Nugroho, M.Cs.',
            'publisher' => 'Andi Publisher',
            'publication_year' => 2025,
            'total_stock' => 6,
            'available_stock' => 6,
            'shelf_location' => 'RAK-JAR-01',
        ]);
        $book5->categories()->attach([
            $categories['Jaringan Komputer']->id,
            $categories['Pemrograman & Web']->id,
        ]);

        // 4. Seed Sample Transactions
        // Transaksi 1: Pengajuan Pending dari Devi (untuk demo approve/reject oleh Admin)
        $loanPending = Loan::create([
            'loan_code' => 'PJM-' . Carbon::today()->format('Ymd') . '-0001',
            'user_id' => $member1->id,
            'loan_date' => Carbon::today(),
            'due_date' => Carbon::today()->addDays(7),
            'status' => 'pending',
            'notes' => 'Referensi tugas proyek Pemrograman Web II',
        ]);
        LoanDetail::create([
            'loan_id' => $loanPending->id,
            'book_id' => $book1->id,
            'quantity' => 1,
        ]);

        // Transaksi 2: Peminjaman Overdue milik Budi Santoso (untuk demo blokir tunggakan & denda pengembalian)
        $loanOverdue = Loan::create([
            'loan_code' => 'PJM-' . Carbon::today()->subDays(12)->format('Ymd') . '-0002',
            'user_id' => $memberOverdue->id,
            'approved_by' => $admin1->id,
            'loan_date' => Carbon::today()->subDays(12),
            'due_date' => Carbon::today()->subDays(5), // Terlambat 5 hari -> estimasi denda Rp 10.000
            'status' => 'overdue',
            'notes' => 'Dipinjam untuk persiapan UAS',
        ]);
        LoanDetail::create([
            'loan_id' => $loanOverdue->id,
            'book_id' => $book4->id,
            'quantity' => 1,
        ]);

        // Transaksi 3: Riwayat Selesai (Returned) milik Devi
        $loanReturned = Loan::create([
            'loan_code' => 'PJM-' . Carbon::today()->subDays(20)->format('Ymd') . '-0003',
            'user_id' => $member1->id,
            'approved_by' => $admin2->id,
            'loan_date' => Carbon::today()->subDays(20),
            'due_date' => Carbon::today()->subDays(13),
            'return_date' => Carbon::today()->subDays(14),
            'status' => 'returned',
            'fine_amount' => 0,
            'notes' => 'Selesai dibaca tepat waktu',
        ]);
        LoanDetail::create([
            'loan_id' => $loanReturned->id,
            'book_id' => $book2->id,
            'quantity' => 1,
            'book_condition_return' => 'baik',
        ]);
    }
}
