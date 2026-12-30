# MONIFY — Take Control of Your Money.

Aplikasi pencatatan keuangan & anggaran bulanan untuk mahasiswa kos (PHP Native + MySQL + Vanilla JS).

## Menjalankan di XAMPP
1. Salin folder `monify/` ke `C:\xampp\htdocs\monify` (nama folder harus `monify`, atau ubah `BASE_URL` di `config/database.php`).
2. Start **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka phpMyAdmin → tab **Import** → pilih `database/monify_db.sql` → Go.
4. Buka `http://localhost/monify/` dan daftar akun baru.
5. (Opsional) Data contoh: buka `http://localhost/monify/database/seed_demo.php`, lalu login `demo@monify.test` / `demo12345`. Hapus file seed setelah dipakai.

Butuh PHP 8.0+ (bawaan XAMPP terbaru) dan MySQL 8 / MariaDB 10.2+. Jika user MySQL bukan `root` tanpa password, ubah `config/database.php`.

## Fitur tambahan
- **Landing page** — `http://localhost/monify/` kini menampilkan landing page (hero, fitur, cara kerja, manfaat). Tombol *Login* / *Get Started* mengarah ke `login.php` / `register.php`; jika sudah login, tombol berubah menjadi *Buka Dashboard*.
- **Export data (PDF, Excel .xlsx, CSV)** — tombol **Export** ada di halaman **Transactions** (mengikuti pencarian/filter/urutan yang sedang aktif, mencakup semua halaman hasil filter) dan **Reports** (laporan bulan & tahun yang dipilih).
  - Tidak memerlukan composer/library. Excel membutuhkan ekstensi PHP `zip` (aktif secara default di XAMPP).
  - Batas 10.000 baris per export; jika lebih, persempit filter.
  - CSV memakai pemisah koma dan UTF-8 (BOM). Jika Excel versi Indonesia menaruh semua kolom dalam satu kolom, gunakan *Data → From Text/CSV*, atau pakai format Excel (.xlsx).

