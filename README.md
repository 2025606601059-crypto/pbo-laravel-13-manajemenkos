# Kos Sahal - Sistem Manajemen Indekos & Asrama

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
5. Buka `http://localhost/PBO/public/` untuk beranda Kos Sahal, lalu pilih
   **Masuk** untuk membuka halaman login.

## Pengingat jatuh tempo tagihan

- Setiap tagihan memiliki tanggal jatuh tempo, dengan nilai awal tanggal 10
  yang dapat diubah saat tagihan dibuat.
- Admin melihat pengingat tagihan terlambat dan tagihan yang jatuh tempo dalam
  7 hari ke depan di dashboard dan halaman Tagihan.
- Setelah mengimpor schema awal, jalankan SQL berikut satu kali melalui
  phpMyAdmin. Tagihan yang sudah ada akan menggunakan tanggal 10 pada bulan dan
  tahun tagihannya.

```sql
USE manajemen_indekos;

ALTER TABLE billings
    ADD COLUMN due_date DATE NULL AFTER billing_year;

UPDATE billings
SET due_date = STR_TO_DATE(
    CONCAT(billing_year, '-', LPAD(billing_month, 2, '0'), '-10'),
    '%Y-%m-%d'
)
WHERE due_date IS NULL;

ALTER TABLE billings
    MODIFY due_date DATE NOT NULL;
```

## Kategori peruntukan kamar

Jalankan `database/migrations/2026_12_16_add_room_audience.sql` satu kali melalui
phpMyAdmin. Kamar yang sudah ada akan menggunakan kategori Mahasiswa secara
default; kategori kamar dapat disesuaikan dari menu Data Kamar.

## Pembayaran sewa tahunan

Jalankan `database/migrations/2026_12_16_add_annual_prepayments.sql` satu kali
melalui phpMyAdmin. Pembayaran 12 bulan di muka mendapat diskon 10% untuk sewa
kamar saja; utilitas tetap dibuat sebagai tagihan bulanan terpisah. Periode
tahunan tidak dapat dibuat jika sudah ada tagihan bulanan pada periode tersebut.
Pendapatan sewa tahunan direkap pada bulan pembayaran diterima.

## Aturan Kos

Jalankan `database/migrations/2026_12_16_create_house_rules.sql` satu kali
melalui phpMyAdmin. Aturan awal ditampilkan pada halaman publik **Aturan Kos**;
admin dapat mengubah daftar aturan dari halaman tersebut.

## Akun demo

- Admin: `admin` / `admin123`
- Penghuni: `penghuni` / `admin123`
- Menu Profil menampilkan informasi akun dan memungkinkan pengguna mengubah
  password minimal 8 karakter setelah memverifikasi password saat ini.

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
