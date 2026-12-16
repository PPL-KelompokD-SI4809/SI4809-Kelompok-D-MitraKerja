# Code Smell Explorer untuk MitraKerja

Alat ini menganalisis file PHP dalam folder `app` pada salinan proyek di komputer masing-masing. Hasilnya termasuk perubahan lokal yang belum di-commit. Analisis bersifat heuristik: periksa temuan dan perilaku aplikasi sebelum melakukan refactoring.

## Persiapan

1. Lakukan `git pull` untuk mendapatkan folder `code-smell-explorer`.
2. Pastikan Python 3.8 atau lebih baru tersedia: `python --version` (atau `py --version` di Windows). Tidak perlu memasang package Python tambahan.
3. Buka terminal pada folder utama proyek, sejajar dengan `artisan`.

## Jalankan analisis

Di PowerShell, Command Prompt, atau terminal VS Code:

```bash
python code-smell-explorer/analyzer/build.py
```

Jika Windows menggunakan launcher `py`:

```powershell
py -3 code-smell-explorer/analyzer/build.py
```

Tunggu sampai jumlah kelas dan temuan muncul. Buka `code-smell-explorer/index.html` dengan browser. Klik **Classes**, cari kelas yang diperiksa, lalu buka **Smells**, **Clones**, atau **Source**.

Setelah mengubah kode, jalankan kembali perintah analisis dan refresh browser dengan **Ctrl + F5**. Membuka `index.html` saja tidak memperbarui hasil.

`data.js` dan `sources.js` dibuat secara lokal dan tidak di-commit; `sources.js` berisi salinan kode yang dianalisis. Hindari membagikan hasil jika kode lokal berisi informasi yang tidak ingin dibagikan. Nama file dan hasil dapat berbeda antaranggota sesuai kondisi checkout masing-masing.

Analisis hanya mencakup file `.php` di `app`, bukan Blade di `resources/views`, routes, migrations, atau library di `vendor`. Parser menggunakan pendekatan sederhana dan tidak memahami seluruh perilaku Laravel maupun sintaks PHP; angka serta prioritas adalah petunjuk untuk ditinjau, bukan bukti bug. Jalankan pengujian aplikasi setelah perubahan.

Secara opsional, untuk menganalisis checkout lain, atur `SRC_ROOT` ke folder utamanya sebelum menjalankan script. Di PowerShell:

```powershell
$env:SRC_ROOT = 'C:\lokasi\mitrakerja-pplcode'
python code-smell-explorer/analyzer/build.py
```
