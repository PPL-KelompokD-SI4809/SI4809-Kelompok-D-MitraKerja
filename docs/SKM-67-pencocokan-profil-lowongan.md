# SKM-67 · Aturan pencocokan profil dan lowongan

**Draf untuk ditinjau tim profil dan lowongan.** Tujuannya membantu pencari kerja melihat bagian profil yang relevan dengan satu lowongan. Hasil tidak menentukan kelulusan, membatasi lamaran, atau mengubah status lowongan.

## Data yang bisa dibandingkan

| Data profil | Data lowongan | Arti hasil |
| --- | --- | --- |
| `skills[].name` | `required_skills[]` | Keterampilan wajib yang tercantum di profil |
| `skills[].name` | `preferred_skills[]` | Keterampilan tambahan yang tercantum di profil |
| `experience[].position` | `experience_requirements[].field` | Nama posisi yang sama dengan bidang pengalaman yang diminta |
| `education[].program` | `education_field` | Jurusan yang tertulis di profil |

Profil menyimpan **jenjang atau jurusan** dalam satu kolom bebas. Misalnya, `S1 Sistem Informasi` memuat keduanya, sedangkan `IPA` hanya memuat jurusan. Kecocokan jurusan saja belum membuktikan pemenuhan jenjang minimal.

**Yang belum bisa dinilai**

- Profil tidak memuat durasi kerja, tingkat bahasa, atau preferensi lokasi, tipe pekerjaan dan sistem kerja. Pertahankan lokasi dan tipe kerja sebagai filter SKM-66.
- Jenjang minimum memerlukan kesepakatan tim tentang kesetaraan jenjang dan penulisan program. Jangan menggabungkan jenjang dari satu riwayat dengan jurusan dari riwayat lain.
- Nama, email, institusi, perusahaan terdahulu dan isi CV tidak dipakai. Jangan menebak keterampilan dari judul posisi atau deskripsi bebas.

Sumber data di kode adalah [struktur profil](../app/Http/Controllers/JobSeekerProfileDetailController.php), [validasi lowongan](../app/Http/Controllers/JobVacancyDraftController.php), [model profil](../app/Models/JobSeekerProfileDetail.php) dan [model lowongan](../app/Models/JobVacancy.php).

## Cara menghitung

1. Periksa `JobVacancy::isActive()`. Saat ini hanya status `approved` yang aktif. Untuk status lain, hentikan perhitungan.
2. Rapikan spasi dan abaikan perbedaan huruf besar atau kecil. Buang teks kosong dan nilai selain teks. Hitung setiap istilah unik sekali. Pertahankan tanda baca dan cocokkan seluruh istilah. Misalnya, `SQL` berbeda dari `MySQL` dan `C` berbeda dari `C++`.
3. Hitung **berapa keterampilan wajib yang tercantum di profil dari seluruh keterampilan wajib unik pada lowongan**. Gunakan urutan dan ejaan pertama dari lowongan untuk menyebutkan yang cocok. Jika ada keterampilan yang tercantum sebagai wajib sekaligus tambahan, hitung hanya di kelompok wajib.
4. Lakukan perbandingan terpisah untuk keterampilan tambahan, bidang pengalaman dan jurusan. Hasil tiap kelompok berdiri sendiri. Tidak ada bobot gabungan atau ambang kelulusan.
5. Untuk pengalaman, ambil semua bidang unik yang terisi. Jika daftar kosong atau tidak memuat bidang yang bisa dipakai, gunakan `experience_field` dari data lama. Jumlah bulan, termasuk nol, tidak memengaruhi kesamaan nama bidang.
6. Untuk jurusan, abaikan awalan jenjang yang dikenali (SMA, SMK, SMA/SMK, Diploma, D1–D4, S1–S3) dan akhiran `(Cum Laude)`. Contohnya, `Diploma III Informatika` menghasilkan `Informatika`. Jika hanya ada jenjang, jurusan belum diketahui. Frasa `semua jurusan` berarti tidak ada batasan jurusan.

**Batas perbandingan teks.** Belum ada kamus padanan istilah tim. Contohnya, `Excel` dan `Microsoft Excel` tetap berbeda. Kolom jurusan bebas yang memuat beberapa alternatif diperlakukan sebagai satu teks. Hasil nol berarti tidak ditemukan istilah yang sama dalam data yang tercatat.

## Data kosong

[VacancyMatcher::compare](../app/Services/VacancyMatcher.php) membandingkan satu profil dengan satu lowongan. Hasilnya berisi empat kelompok, yaitu `required_skills`, `preferred_skills`, `experience_fields` dan `education_field`. Setiap kelompok menyimpan jumlah istilah unik lowongan dalam `total` dan daftar istilah yang ditemukan dalam `matched`.

| Kondisi | Hasil | Makna bagi pencari kerja |
| --- | --- | --- |
| Lowongan belum aktif | Hasil keseluruhan `null` | Tidak ditampilkan |
| Lowongan tidak menetapkan syarat kelompok ini | `total = 0`, `matched = null` | Lewati kelompok ini, termasuk jika profil juga kosong |
| Profil baru atau bagian profil kosong | `total > 0`, `matched = null` | Belum dapat dibandingkan |
| Ada data di kedua sisi tanpa istilah yang sama | `total > 0`, `matched = []` | Ditemukan 0 dari jumlah yang diminta |
| Ada istilah yang sama | `total > 0`, `matched` berisi istilah | Tampilkan jumlah yang ditemukan dan nama istilahnya |

## Contoh hitung manual

Gunakan lowongan **Analis Data** yang sudah disetujui. Keterampilan wajibnya SQL, Excel dan Python. Keterampilan tambahannya Power BI dan SQL. Perusahaan meminta pengalaman Analis Data selama 12 bulan, pendidikan S1 jurusan Sistem Informasi dan bahasa Inggris tingkat Mahir.

Profil contoh memiliki keterampilan Excel, SQL dan Power BI, pengalaman sebagai Analis Data serta pendidikan S1 Sistem Informasi.

| Kelompok | Perhitungan | Hasil |
| --- | --- | --- |
| Wajib | SQL dan Excel ada di profil. Python belum tercantum. | 2 dari 3 |
| Tambahan | SQL sudah masuk kelompok wajib. Power BI tercantum di profil. | 1 dari 1 |
| Bidang pengalaman | Posisi Analis Data sama dengan bidang yang diminta. | 1 dari 1 bidang |
| Jurusan | Setelah awalan S1 dihapus, tersisa Sistem Informasi. | 1 dari 1 jurusan |

Contoh kalimat untuk pencari kerja adalah “2 dari 3 keterampilan wajib tercantum di profilmu, yaitu SQL dan Excel.” Durasi 12 bulan, jenjang minimal dan kemampuan bahasa Inggris belum dinilai.

### Variasi untuk pemeriksaan terpisah

Gunakan keterampilan wajib yang sama. Ubah hanya bagian yang disebutkan pada setiap baris.

| Kasus | Keterampilan profil | Hasil wajib yang diharapkan |
| --- | --- | --- |
| A | Python, Excel, SQL | 3 dari 3 |
| B | Excel, ` sql `, SQL | 2 dari 3 |
| C | MySQL, Power BI | 0 dari 3 |
| D | Belum diisi | Belum dapat dibandingkan |
| E | SQL, tetapi lowongan lama tidak mencantumkan keterampilan wajib | Kelompok wajib dilewati |

## Pemeriksaan sebelum integrasi

- [ ] Dua anggota tim menghitung contoh dan kasus A–E secara terpisah, lalu membandingkan hasilnya.
- [ ] Tim profil dan lowongan menyepakati istilah, aturan data kosong, serta batas perbandingan jurusan dan pengalaman.
- [ ] Saat mengerjakan SKM-68, gunakan profil pencari kerja yang masuk dan daftar lowongan aktif yang telah disetujui. Periksa kembali kesesuaiannya dengan daftar SKM-63.

Pengujian lokal tersedia di [tes aturan](../tests/Unit/VacancyMatcherTest.php) dan [tes alur penyimpanan hingga persetujuan](../tests/Feature/VacancyMatchingTest.php). Jalankan perintah berikut dari direktori proyek pada Laragon. Konfigurasi `phpunit.xml` memakai SQLite di memori.

```powershell
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/phpunit/phpunit/phpunit --filter VacancyMatch
```
