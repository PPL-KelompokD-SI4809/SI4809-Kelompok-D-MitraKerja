# SKM-83 · Pemulihan kata sandi melalui email

Pengguna pencari kerja dan pemberi kerja dapat memilih **Lupa kata sandi?** dari halaman masuk. Sistem memberi pesan konfirmasi yang sama untuk alamat terdaftar, alamat tak dikenal, dan alamat admin. Pemulihan akun admin tetap mengikuti alur pengelolaan admin.

Laravel menyimpan token pada tabel `password_reset_tokens` yang sudah ada. Token berlaku 60 menit. Setelah kata sandi berhasil disimpan, token dihapus dalam transaksi yang sama. Tautan tidak valid, kedaluwarsa, atau sudah dipakai mengarahkan pengguna untuk meminta tautan baru.

Permintaan tautan dan percobaan menyimpan kata sandi masing-masing dibatasi lima kali per menit per IP. Pemeriksaan tautan di halaman reset dibatasi 20 kali per menit per IP. Laravel juga membatasi penerbitan tautan untuk akun yang sama menjadi sekali per 60 detik, termasuk ketika IP berbeda.

## Pengaturan untuk pengiriman email

- Atur `APP_URL` ke alamat HTTPS MitraKerja yang digunakan penerima email. URL pada email diambil dari konfigurasi ini.
- Atur `MAIL_MAILER` dan pengirim ke transport email yang dapat mengirim ke alamat tujuan. Pengaturan `log` di contoh konfigurasi hanya untuk lokal dan tidak mengirim email. Gunakan alamat uji saat mencoba pengiriman dan jaga akses ke log lokal karena berisi tautan pemulihan.
- Jalankan worker untuk antrean aplikasi. Konfigurasi contoh memakai `QUEUE_CONNECTION=database` dengan tabel `jobs` yang sudah ada. Untuk produksi, gunakan antrean asinkron agar waktu respons halaman tidak bergantung pada pengiriman email.
- Gunakan penyimpanan cache bersama untuk pembatasan permintaan jika aplikasi memiliki beberapa instans. Periksa job gagal dan status transport email saat memverifikasi deployment.

Untuk pengujian lokal, jalankan worker dari direktori proyek.

```powershell
php artisan queue:work
```

## Pemeriksaan fitur

```powershell
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/phpunit/phpunit/phpunit --filter PasswordRecoveryTest
```

Tes memeriksa kedua jenis akun, respons seragam, kata sandi yang tidak valid, token sekali pakai dan kedaluwarsa, batas permintaan, serta masuk kembali dengan kata sandi baru. Satu tes merender email asli melalui transport memori dan memeriksa tujuan serta URL. Untuk mengecek deployment, kirim satu tautan ke kotak surat uji, buka tautannya, lalu pastikan kata sandi baru bisa dipakai untuk masuk.
