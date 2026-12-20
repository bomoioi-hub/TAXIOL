# Memasang TAXIOL di InfinityFree (taxiol.infinityfree.io)

Panduan ini memasang TAXIOL di hosting gratis InfinityFree. Hosting ini tidak menyediakan SSH, Composer, cron, maupun symlink, sehingga aplikasi diunggah dalam keadaan sudah terbangun (folder `vendor` dan `public/build` ikut diunggah), database diimpor lewat phpMyAdmin, dan penjadwal `taxiol:dispatch` digantikan oleh pemicu berbasis request web (`TAXIOL_WEB_DISPATCH=true`).

## Langkah 1. Siapkan domain dan database

Di Client Area InfinityFree, pastikan akun hosting untuk `taxiol.infinityfree.io` sudah aktif dan sertifikat SSL gratisnya sudah terpasang (menu SSL Certificates), karena `.htaccess` memaksa semua kunjungan ke HTTPS. Setelah itu buka Control Panel, masuk ke menu MySQL Databases, lalu buat database baru, misalnya `taxiol`. Catat empat nilai yang ditampilkan panel: MySQL Hostname (bentuknya `sqlXXX.infinityfree.com`), nama database lengkap (`if0_XXXXXXXX_taxiol`), MySQL Username (`if0_XXXXXXXX`), dan password akun hosting yang tampil di bagian Account Details.

## Langkah 2. Impor struktur database

Dari menu MySQL Databases, buka phpMyAdmin untuk database tadi, pilih tab Import, lalu unggah `taxiol-database.sql`. Berkas ini berisi 35 tabel beserta data peran dan izin awal, dan hanya boleh diimpor ke database yang masih kosong.

## Langkah 3. Isi berkas `.env`

Buka `htdocs/.env` di komputer Anda sebelum diunggah. `APP_KEY` sudah terisi dari paket build dan jangan diubah setelah situs berjalan. Ganti setiap nilai yang diawali `ISI_` dengan nilai sebenarnya. Bagian database diisi dari Langkah 1. Bagian email memakai SMTP luar di port 587, satu-satunya port SMTP yang diizinkan InfinityFree; untuk Gmail gunakan App Password, bukan kata sandi akun biasa. `GOOGLE_MAPS_API_KEY` dibutuhkan untuk menghitung jarak dan tarif di halaman konfirmasi pesanan, sedangkan `FONNTE_TOKEN` dibutuhkan untuk mengirim kode OTP WhatsApp, karena penumpang wajib memverifikasi nomor sebelum dapat memesan. Tanpa kedua kunci itu situs tetap bisa dibuka, tetapi alur pemesanan berhenti di tahap tersebut.

## Langkah 4. Unggah berkas

Ekstrak `taxiol-infinityfree.zip` di komputer, lalu dengan FileZilla (memakai FTP Hostname, FTP Username, dan password dari Account Details) unggah seluruh isi folder `htdocs` hasil ekstrak ke folder `htdocs` di server, termasuk berkas tersembunyi `.htaccess` dan `.env`. Hapus dulu berkas bawaan InfinityFree seperti `index2.html` jika masih ada. Jumlah berkasnya sekitar 14 ribu, jadi pengunggahan pertama bisa memakan waktu cukup lama; biarkan FileZilla menyelesaikan antreannya dan ulangi berkas yang gagal (menu Failed transfers).

## Langkah 5. Buat akun administrator

Buka `https://taxiol.infinityfree.io/register` dan daftar memakai email Anda. Setelah itu kembali ke phpMyAdmin, buka tab SQL, tempel isi `jadikan-admin.sql`, ganti alamat email di dalamnya dengan email yang baru didaftarkan, lalu jalankan. Akun tersebut menjadi Super Admin dengan email dan nomor yang sudah dianggap terverifikasi, dan dapat masuk ke `/admin/dashboard`. Dari panel admin, isi kategori armada dan tarif agar landing page menampilkan pilihan kendaraan.

## Catatan batasan InfinityFree

Dispatch pesanan ke pengemudi berjalan setiap kali ada request web, paling sering sekali per 30 detik, karena cron tidak tersedia. Selama ada penumpang yang membuka halaman pesanannya (halaman itu memeriksa status setiap 10 detik), tawaran ke pengemudi tetap berjalan. Sistem anti-bot InfinityFree memblokir permintaan yang bukan dari peramban, sehingga webhook dan layanan cron eksternal tidak akan sampai ke aplikasi. Unggahan avatar testimoni dilayani lewat aturan `storage/` di `.htaccess` sebagai pengganti `php artisan storage:link`.

Untuk memperbarui situs setelah ada perubahan kode, cukup unggah ulang berkas yang berubah (biasanya `app`, `resources/views`, dan `public/build`); jika ada migrasi baru, jalankan SQL perubahannya lewat phpMyAdmin.
