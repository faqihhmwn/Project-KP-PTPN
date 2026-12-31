# Simpelkes PTPN I Regional 7

Simpelkes adalah aplikasi web untuk mencatat dan merekap laporan kesehatan bulanan dari unit-unit PTPN I Regional 7. Petugas unit mengisi data unitnya sendiri. Admin pusat melihat semua unit, mengunci periode yang sudah selesai, dan mengelola rekap biaya.

**Dokumen lain:** [Arsitektur dan keterbatasan](docs/arsitektur.md) · [Panduan deploy produksi](docs/deploy.md)

## Fitur

| Fitur | Unit | Admin |
|---|---|---|
| 15 laporan standar (kependudukan, penyakit, opname, KB, imunisasi, kecelakaan kerja, dan lainnya) | Isi, ubah, dan export data unitnya | Lihat, ubah, dan export semua unit |
| Kategori Khusus (pencatatan per nama) | Data unitnya | Semua unit |
| Validasi laporan per bulan | – | Kunci dan batalkan dari dashboard |
| Data obat, penerimaan, dan pemakaian harian | Data unitnya | Per unit, dengan simpan otomatis |
| Validasi rekapitulasi obat | – | Kunci dan batalkan per bulan |
| Analisis pemakaian obat | Data unitnya | Semua unit |
| Rekap biaya Regional, iuran BPJS, dan dana Kapitasi | – | Kelola dan validasi |
| Export Excel | Data unitnya | Semua unit |

Sisa stok obat terbawa otomatis ke bulan berikutnya. Server menolak pemakaian yang melebihi stok dan perubahan pada bulan yang sudah dikunci.

## Teknologi

| Bagian | Versi |
|---|---|
| PHP | 8.2 sampai 8.4 (dikembangkan di 8.3) |
| Laravel | 12 |
| Database | MariaDB 10.11 (produksi) atau SQLite (lokal dan tes) |
| Export Excel | Maatwebsite Excel 3.1, PhpSpreadsheet 1.30 |
| Tampilan aplikasi | AdminLTE 4 (beta 3), Bootstrap 5.3, jQuery 3.7 |
| Halaman login dan profil | Tailwind CSS 3, Alpine.js 3, Vite 6 |
| Pengujian | Pest 3 |

Bootstrap, jQuery, dan ikon dimuat dari CDN, jadi browser pengguna perlu akses internet.

## Instalasi lokal

### Yang dibutuhkan

- PHP dengan ekstensi `dom`, `fileinfo`, `gd`, `mbstring`, `simplexml`, `xml`, `xmlreader`, `xmlwriter`, `zip`, serta `pdo_mysql` atau `pdo_sqlite`
- Composer 2
- Node.js 20 atau 22, beserta npm
- MariaDB, atau SQLite jika tidak ingin memasang server database

### Langkah

1. Ambil kode, lalu masuk ke folder proyek. Pasang dependensinya:

   ```bash
   composer install
   npm ci
   ```

2. Siapkan konfigurasi:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Pilih database di `.env`:

   - **MariaDB:** buat database kosong, lalu isi `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
   - **SQLite:** beri tanda `#` pada semua baris `DB_` di Opsi 1, aktifkan `DB_CONNECTION=sqlite` di Opsi 2, lalu jalankan `touch database/database.sqlite`.

4. Buat tabel dan isi data awal:

   ```bash
   php artisan migrate --seed
   ```

5. Bangun aset, lalu jalankan aplikasi:

   ```bash
   npm run build
   php artisan serve
   ```

   Buka <http://localhost:8000>. Langkah `npm run build` wajib karena tanpa itu halaman login menampilkan error 500.

Saat mengubah tampilan, jalankan `npm run dev` di terminal kedua sebagai pengganti `npm run build`.

### Login

Pilih jenis akun pada isian **Login Sebagai**. Akun unit dan admin disimpan di tabel terpisah.

Di environment `local`, `migrate --seed` membuat akun contoh berikut lewat `AkunLokalSeeder`. Kata sandi semuanya `password`.

| Login Sebagai | Email |
|---|---|
| Admin | `admin@example.test` |
| User (Unit) | `bege@example.test` |
| User (Unit) | `beki@example.test` |

Aplikasi tidak menyediakan pendaftaran mandiri. Buat akun lain dengan `php artisan akun:buat`.

> `AkunLokalSeeder` menolak jalan di luar environment `local` dan `testing`. Jangan pernah memakai `APP_ENV=local` di server yang bisa diakses orang lain.

## Perintah Artisan khusus

| Perintah | Kegunaan | Kapan dipakai |
|---|---|---|
| `php artisan akun:buat` | Membuat akun unit atau admin lewat tanya jawab | Setiap ada petugas atau admin baru |
| `php artisan data:cek-integritas` | Melaporkan data ganda dan data yatim, tanpa mengubah apa pun | Sebelum migrasi di database lama, atau saat migrasi berhenti |
| `php artisan data:cek-integritas --perbaiki-yatim` | Membuat arsip untuk obat yang hilang, dan mengosongkan rujukan ke akun atau unit yang sudah tidak ada. Riwayat tidak dihapus | Hanya saat migrasi berhenti karena data yatim. Backup dulu |
| `php artisan obat:fix-stock --dry-run` | Menampilkan obat yang kolom `stok_sisa`-nya tidak cocok dengan riwayat, tanpa menyimpan | Setelah migrasi data lama, atau saat sisa stok di dashboard terlihat janggal |
| `php artisan obat:fix-stock` | Menyimpan hasil hitung ulang tersebut | Setelah hasil `--dry-run` diperiksa |

Data yatim adalah baris yang merujuk data yang sudah dihapus, misalnya riwayat pemakaian untuk obat yang sudah tidak ada.

Contoh membuat akun tanpa tanya jawab:

```bash
php artisan akun:buat unit --nama="Nama Petugas" --email=petugas@example.test --unit=BEGE --acak
php artisan akun:buat admin --nama="Nama Admin" --email=pusat@example.test --acak
```

Opsi `--acak` membuat kata sandi acak dan menampilkannya sekali saja. Nilai `--unit` berisi ID atau nama unit yang persis sama.

## Menjalankan tes

```bash
composer test
```

Perintah itu membersihkan cache konfigurasi, lalu menjalankan `php artisan test`. Tes memakai SQLite di memori, dan aset harus sudah dibangun dengan `npm run build`.

> **Jangan jalankan tes saat cache konfigurasi aktif.** Setelah `php artisan config:cache`, tes mengabaikan `phpunit.xml` dan **mengosongkan database di `.env`**. Jalankan `php artisan config:clear` dulu jika memakai `php artisan test` langsung.

Untuk menguji di MariaDB, buat database **kosong khusus tes**, lalu salin konfigurasi tesnya:

```bash
cp phpunit.xml phpunit.mariadb.xml
```

Di salinan itu, ubah `DB_CONNECTION` menjadi `mariadb` dan `DB_DATABASE` menjadi nama database tes. Host, pengguna, dan kata sandi diambil dari `.env`. Setelah itu jalankan:

```bash
php artisan config:clear
php artisan test --configuration=phpunit.mariadb.xml
```

> Tes mengosongkan database yang dipakainya. Jangan arahkan ke database yang berisi data. Salinan konfigurasi itu juga tidak perlu di-commit.

## Struktur singkat

| Lokasi | Isi |
|---|---|
| `app/Enums/JenisLaporan.php` | Daftar jenis laporan; sumber untuk route, menu, dan judul |
| `app/Http/Controllers` | Controller, dikelompokkan per modul |
| `app/Services` | Aturan bisnis: stok, kunci periode, laporan, rekap biaya |
| `app/Policies` | Aturan akses antar-unit |
| `app/Exports` | Kelas export Excel |
| `resources/views/layouts/admin-lte` | Kerangka halaman aplikasi |
| `tests/Feature` | Tes per modul |

Penjelasan tiap bagian dan daftar keterbatasan ada di [docs/arsitektur.md](docs/arsitektur.md).

## Masalah umum

| Gejala | Penyebab dan solusi |
|---|---|
| Halaman login error 500, log berisi `Vite manifest not found` | Aset belum dibangun. Jalankan `npm run build` |
| `Akun Anda belum terhubung ke unit mana pun.` | Akun unit tidak punya `unit_id`. Hubungkan akun ke unitnya, atau buat akun baru dengan `akun:buat` |
| Migrasi berhenti dengan pesan `Migrasi dihentikan` | Ada data ganda atau data yatim. Ikuti [panduan deploy](docs/deploy.md#5-jalankan-migrasi) |
| Perubahan `.env` tidak terbaca | Konfigurasi masih tersimpan di cache. Jalankan `php artisan config:clear` |
| Email "Lupa kata sandi" tidak terkirim | `MAIL_MAILER=log` hanya menulis email ke `storage/logs`. Isi pengaturan SMTP |
