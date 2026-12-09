# Sistem Manajemen Indekos & Asrama

Aplikasi web Native PHP OOP untuk tugas PBO Semester 3 oleh Arif Sahal Al-Azmi.

## Teknologi

- PHP 8.x dengan namespace dan autoload PSR-4
- PDO MySQL dengan prepared statement
- Bootstrap 5 CDN
- Session dan password hashing Bcrypt

## Instalasi XAMPP

1. Salin folder proyek ke `C:\xampp\htdocs\PBO`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buat/import database melalui phpMyAdmin dengan membuka file
   `database/schema_and_seed.sql`.
4. Sesuaikan kredensial database pada `config/database.php` jika diperlukan.
5. Buka `http://localhost/PBO/public/login.php`.

## Akun demo

- Admin: `admin` / `admin123`
- Penghuni: `penghuni` / `admin123`

## Struktur OOP

- `App\Core\Database`: singleton, PDO, prepared statement, dan transaksi.
- `App\Core\Auth`: session dan autentikasi password.
- `App\Interfaces\MonthlyBillingInterface`: kontrak invoice dan pelunasan.
- `App\Models\BoardingRoom`: abstract parent kamar.
- `App\Models\AcRoom` dan `NonAcRoom`: inheritance dan polymorphism.
- `App\Models\Tenant`, `Billing`, dan `Complaint`: model domain.
- `App\Services\*`: CRUD dan logika database terpisah dari view.

## Demonstrasi UAS

1. Login sebagai admin untuk membuka dashboard dan statistik.
2. Buka Kamar, tunjukkan filter serta koleksi objek AC/Non-AC.
3. Jelaskan bahwa `AcRoom::calculateMonthlyRate()` menambah biaya perawatan
   AC, sedangkan `NonAcRoom::calculateMonthlyRate()` memakai tarif dasar.
4. Buka Penghuni untuk membuat check-in atau melakukan check-out.
5. Buat tagihan untuk penghuni aktif, tambahkan token dan air, lalu ubah status
   menjadi lunas.
6. Ajukan dan tangani komplain fasilitas.
7. Buka laporan, pilih bulan/tahun, lalu cetak atau simpan sebagai PDF.

## Alur keamanan

- Semua halaman dashboard dilindungi session.
- Query database menggunakan PDO prepared statement.
- Output HTML melalui helper `h()` dan `htmlspecialchars`.
- Registrasi password menggunakan `password_hash()` dan login menggunakan
  `password_verify()`.
