# TAXIOL

TAXIOL adalah platform pemesanan taksi online untuk Indonesia yang dibangun dengan Laravel 12, Bootstrap 5, dan MariaDB/MySQL. Aplikasi ini melayani tiga peran sekaligus: penumpang memesan perjalanan dan melihat tarif sebelum pesanan dibuat, pengemudi menerima tawaran pesanan terdekat lalu menjalankan perjalanan, dan administrator memverifikasi pengemudi serta mengelola armada, tarif, promo, dan konten landing page. Seluruh antarmuka berbahasa Indonesia, menggunakan zona waktu Asia/Jakarta, dan menampilkan nilai uang dalam Rupiah.

![Landing page TAXIOL dengan formulir pesan dan pratinjau tarif](docs/screenshots/landing.png)

## Tangkapan layar

Semua tangkapan layar diambil dari instalasi lokal dengan data contoh.

| Landing page (seluler) | Pilihan armada |
| --- | --- |
| ![Landing page di layar ponsel](docs/screenshots/landing-mobile.png) | ![Kartu kategori armada dengan tarif dasar](docs/screenshots/landing-armada.png) |

| Beranda penumpang | Detail perjalanan |
| --- | --- |
| ![Beranda penumpang dengan pesanan aktif dan riwayat](docs/screenshots/passenger-dashboard.png) | ![Detail perjalanan dengan rute dan argometer tarif](docs/screenshots/booking-detail.png) |

| Dashboard pengemudi | Halaman masuk |
| --- | --- |
| ![Dashboard pengemudi dengan status online](docs/screenshots/driver-dashboard.png) | ![Formulir masuk](docs/screenshots/login.png) |

| Dashboard administrator | Verifikasi pengemudi |
| --- | --- |
| ![Dashboard administrator dengan angka operasional](docs/screenshots/admin-dashboard.png) | ![Daftar pengemudi yang menunggu verifikasi](docs/screenshots/admin-drivers.png) |

![Manajemen kategori armada](docs/screenshots/admin-categories.png)

## Fitur

**Penumpang.** Penumpang mendaftar dengan email dan nomor telepon, memverifikasi email, lalu memverifikasi nomor WhatsApp dengan kode OTP sebelum boleh memesan. Formulir pesan di landing page mendukung tiga mode, yaitu pesan sekarang, jadwalkan penjemputan, dan sewa harian. Tarif total dihitung dari jarak rute Google Maps dan ditampilkan di halaman konfirmasi sebelum pesanan dibuat, termasuk potongan kode promo bila ada. Setelah memesan, status perjalanan diperbarui otomatis. Penumpang dapat membatalkan pesanan sampai pengemudi tiba, mengajukan pengaduan, dan melihat riwayat perjalanan.

**Keamanan perjalanan.** Verifikasi berjalan dua arah. Penumpang mencocokkan nomor polisi kendaraan yang datang, sedangkan pengemudi memasukkan kode verifikasi dari penumpang. Perjalanan baru dapat dimulai setelah keduanya terverifikasi. Percobaan gagal dibatasi, verifikasi dikunci sementara bila batas terlampaui, dan percobaan mencurigakan dari satu alamat IP di beberapa pesanan dideteksi.

**Pengemudi.** Calon pengemudi mendaftarkan data kendaraan dan mengunggah KTP, SIM, dan STNK. Dokumen disimpan di disk privat dan hanya bisa dibuka administrator. Setelah disetujui, pengemudi dapat berstatus online, menerima atau menolak tawaran pesanan, lalu menjalankan perjalanan dari tiba di lokasi sampai menerima pembayaran tunai. Tarif akhir dihitung dari jarak perjalanan yang tercatat.

**Dispatch.** Perintah `taxiol:dispatch` berjalan setiap menit melalui scheduler Laravel. Perintah ini mengirim tawaran ke pengemudi online terdekat dalam radius 5 km, mengalihkan tawaran yang kedaluwarsa setelah 60 detik ke pengemudi berikutnya, memulai pesanan terjadwal, dan membatalkan pesanan yang tidak mendapat pengemudi. Semua nilai ini diatur di `config/taxiol.php`.

**Administrator.** Hak akses diatur dengan RBAC berbasis izin, dengan dua peran admin: Super Admin memiliki semua izin, sedangkan Admin Operator memiliki izin terbatas. Panel admin mencakup verifikasi pengemudi, manajemen pengguna, kategori armada, aturan tarif, promo dan diskon, testimoni, moderasi ulasan, pengaduan, statistik landing page, pengaturan sistem, unduhan laporan pesanan dalam format CSV, dan audit log untuk setiap perubahan penting.

## Kebutuhan

Aplikasi ini membutuhkan PHP 8.2 atau lebih baru dengan ekstensi `mbstring`, `xml`, `curl`, `zip`, `bcmath`, `intl`, `gd`, dan `pdo_mysql`. Selain itu dibutuhkan Composer, Node.js 20, serta MariaDB 10.11 atau MySQL 8. Dispatch memakai fungsi SQL `LEAST`, sehingga SQLite tidak didukung untuk alur pengemudi.

## Instalasi

Repositori ini berisi berkas khusus TAXIOL yang ditimpakan ke kerangka Laravel 12, sama seperti langkah pada workflow `.github/workflows/tests.yml`.

```bash
composer create-project laravel/laravel:^12.0 taxiol
git clone https://github.com/bomoioi-hub/TAXIOL.git taxiol-src
cp -r taxiol-src/. taxiol/          # timpa kerangka dengan berkas TAXIOL
cd taxiol
rm -f tests/Feature/ExampleTest.php tests/Unit/ExampleTest.php

npm install
npm uninstall tailwindcss @tailwindcss/vite
npm install bootstrap@5.3 bootstrap-icons chart.js
npm run build
```

Atur koneksi database di `.env` (`DB_CONNECTION=mariadb` atau `mysql`), lalu jalankan migrasi dan data peran awal.

```bash
php artisan key:generate
php artisan migrate
php artisan db:seed --class=RbacSeeder
php artisan storage:link
php artisan serve
```

Agar dispatch berjalan, aktifkan scheduler dengan cron `* * * * * php /path/ke/taxiol/artisan schedule:run`, atau jalankan `php artisan schedule:work` saat pengembangan.

Untuk membuat Super Admin pertama, daftar lewat `/register`, lalu ubah perannya di database.

```sql
UPDATE users
SET role_id = (SELECT id FROM roles WHERE name = 'super_admin'),
    email_verified_at = NOW(), phone_verified_at = NOW()
WHERE email = 'email-anda@contoh.com';
```

## Konfigurasi

| Variabel `.env` | Kegunaan |
| --- | --- |
| `GOOGLE_MAPS_API_KEY` | Geocoding dan jarak rute untuk menghitung tarif di halaman konfirmasi |
| `OTP_PROVIDER` | `fonnte`, `meta`, atau `log` (bawaan; kode hanya ditulis ke log, cocok untuk pengembangan) |
| `FONNTE_TOKEN` | Token pengiriman OTP WhatsApp lewat Fonnte |
| `META_WA_TOKEN`, `META_WA_PHONE_NUMBER_ID` | Pengiriman OTP lewat WhatsApp Cloud API |
| `MAIL_*` | SMTP untuk email verifikasi akun |
| `TAXIOL_CONTACT_EMAIL`, `TAXIOL_CONTACT_PHONE` | Kontak yang tampil di footer |
| `TAXIOL_SOCIAL_*` | Tautan Instagram, Facebook, TikTok, X, dan YouTube di footer |
| `GOOGLE_PLAY_URL`, `APP_STORE_URL` | Tautan unduhan aplikasi di bagian ajakan landing page |

Batas pemesanan, radius dan waktu tawaran dispatch, interval pembaruan status, serta aturan verifikasi perjalanan diatur di `config/taxiol.php`. Daftar izin dan peran ada di `config/rbac.php`.

## Pengujian

Test fitur memakai MariaDB sesuai `phpunit.xml`, dengan database `taxiol_test`, pengguna `root`, dan kata sandi `root`.

```bash
php artisan test
```

Workflow GitHub Actions `tests` membangun kerangka Laravel 12 dari awal, menimpanya dengan berkas repositori ini, membangun aset, lalu menjalankan seluruh test pada MariaDB 10.11. Workflow ini dijalankan manual dari tab Actions.

## Struktur

| Folder | Isi |
| --- | --- |
| `app/Services` | Logika inti: pemesanan dan tarif, dispatch pengemudi, verifikasi perjalanan, OTP, peta, promo, dan audit |
| `app/Http/Controllers` | Controller per peran (`Admin`, `Driver`, `Passenger`), autentikasi, dan OTP |
| `resources/views` | Tampilan Blade untuk landing page, penumpang, pengemudi, dan panel admin |
| `resources/css/app.css` | Sistem desain: token warna, tipografi, dan komponen di atas Bootstrap 5 |
| `database/migrations` | Skema 26 tabel TAXIOL beserta perubahan pada tabel `users` |
| `tests/Feature` | Test fitur untuk setiap alur utama |
