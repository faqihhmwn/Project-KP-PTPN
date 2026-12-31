# Panduan deploy produksi

Panduan ini untuk memperbarui server yang **database-nya sudah berisi data**. Untuk pemasangan dari nol, lihat [README](../README.md#instalasi-lokal).

Coba dulu seluruh langkah di server uji yang memakai salinan database produksi. Di sana data ganda dan data yatim akan ketahuan sebelum hari deploy.

## Tiga larangan

1. **JANGAN jalankan `php artisan db:seed`, `migrate --seed`, atau `UnitSeeder` di produksi.** `UnitSeeder` berisi 31 unit, sedangkan produksi memiliki 28 klinik, jadi unit ekstra bisa ikut masuk. Seeder lain juga dapat menimpa nama kategori yang sudah ada.
2. **JANGAN jalankan `migrate:rollback`, `migrate:refresh`, `migrate:reset`, atau `migrate:fresh` di produksi.** Alasannya ada di bagian [Rollback](#rollback).
3. **JANGAN jalankan `php artisan key:generate` di server yang sudah berjalan.** Pertahankan `APP_KEY` lama.

## Langkah deploy

### 1. Backup

Tutup aplikasi dulu supaya tidak ada data yang masuk setelah backup dibuat:

```bash
php artisan down --with-secret
```

Perintah itu menampilkan tautan rahasia. Simpan tautannya, karena hanya lewat tautan itu aplikasi bisa dibuka selama ditutup. Jika versi lama belum mendukung opsi ini, cukup jalankan `php artisan down`.

Lalu backup database dan berkas aplikasi ke lokasi di luar folder aplikasi. Ganti nilai dalam `<...>`:

```bash
mysqldump --single-transaction --routines --triggers -u <pengguna> -p <database> > <folder-backup>/simpelkes.sql
cp .env <folder-backup>/env-produksi
tar -czf <folder-backup>/simpelkes-berkas.tar.gz --exclude=node_modules --exclude=vendor .
git rev-parse HEAD > <folder-backup>/versi-lama.txt
```

Pastikan backup bisa dipulihkan: impor ke database kosong lain, lalu bandingkan jumlah baris beberapa tabel. Folder backup memuat data dan kata sandi, jadi batasi aksesnya dan jangan masukkan ke repo.

### 2. Ambil kode baru dan atur `.env`

```bash
git fetch --tags
git checkout <tag-atau-commit-baru>
```

Periksa nilai berikut di `.env` produksi. Jangan menimpanya dengan `.env.example`.

| Kunci | Nilai |
|---|---|
| `APP_NAME` | `"Simpelkes PTPN 7"` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | Alamat lengkap aplikasi, diawali `https://` |
| `APP_LOCALE` | `id` |
| `LOG_LEVEL` | `warning` |
| `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi database produksi. Untuk server MariaDB, `mysql` maupun `mariadb` bisa dipakai |

`APP_ENV` wajib `production`. Dengan nilai `local`, seeder akun contoh bisa membuat akun admin dengan kata sandi yang mudah ditebak.

Nama cookie sesi mengikuti `APP_NAME`. Jika nilainya berubah, semua pengguna harus login ulang satu kali.

### 3. Pasang dependensi dan bangun aset

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan optimize:clear
```

Jika server tidak memiliki Node.js, bangun aset di komputer lain dari versi kode yang sama, lalu unggah folder `public/build`.

Folder `storage` dan `bootstrap/cache` harus bisa ditulis oleh pengguna web server.

### 4. Periksa data

```bash
php artisan data:cek-integritas
```

| Hasil | Tindakan |
|---|---|
| `Tidak ada data ganda atau data yatim.` | Lanjut ke langkah 5 |
| Data ganda | Pilih baris yang benar, lalu hapus sisanya **secara manual** di database. Keputusan ini perlu orang yang memahami datanya. Ulangi pemeriksaan sampai bersih |
| Data yatim di `rekap_bpjs_iurans.kategori_iuran_id` | Betulkan kategorinya **secara manual** sekarang. Opsi `--perbaiki-yatim` tidak menanganinya |
| Data yatim lainnya | Lanjut ke langkah 5. Perbaikannya dilakukan di tengah migrasi |

### 5. Jalankan migrasi

Lihat dulu migrasi yang akan dijalankan:

```bash
php artisan migrate:status
```

Tabel `migrations` di produksi hanya mencatat sebagian migrasi, karena banyak tabel dulu dibuat manual. Wajar jika beberapa migrasi lama berstatus `Pending`: migrasi itu melewati tabel yang sudah ada.

```bash
php artisan migrate --force
```

Jika berhenti dengan pesan `Migrasi dihentikan: ... merujuk ... yang sudah tidak ada`, jalankan:

```bash
php artisan data:cek-integritas --perbaiki-yatim
php artisan migrate --force
```

Opsi `--perbaiki-yatim` baru bisa dipakai setelah migrasi berhenti di titik itu. Jika dijalankan lebih awal, perintahnya menolak dan tidak mengubah apa pun. Tidak ada baris riwayat yang dihapus: obat yang hilang dibuatkan arsip bernama `OBAT TERHAPUS #<id>`, dan rujukan ke akun atau unit yang hilang dikosongkan.

Jika berhenti karena data ganda, kembali ke langkah 4, lalu ulangi `migrate --force`. Migrasi yang sudah selesai tidak dijalankan lagi.

Jika berhenti dengan pesan lain, jangan mengubah tabel secara manual. Simpan pesannya dan ikuti bagian [Rollback](#rollback).

Setelah migrasi selesai, periksa hasilnya:

```bash
php artisan migrate:status
php artisan data:cek-integritas
php artisan obat:fix-stock --dry-run
```

Semua migrasi harus berstatus `Ran`. Jika `obat:fix-stock --dry-run` menampilkan selisih, periksa daftarnya sebelum menyimpan dengan `php artisan obat:fix-stock`.

### 6. Pastikan seeder tidak dijalankan

Tidak ada perintah di langkah ini. Data master produksi sudah ada di database, jadi `db:seed` tidak diperlukan. Lihat [Tiga larangan](#tiga-larangan).

### 7. Buat cache dan akun

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jalankan ulang `config:cache` setiap kali `.env` berubah. Jangan pernah menjalankan tes di server produksi: dengan cache ini, tes akan mengosongkan database produksi. Muat ulang PHP-FPM jika server memakai OPcache.

Pendaftaran mandiri tidak tersedia, jadi buat akun baru lewat terminal:

```bash
php artisan akun:buat
```

### 8. Uji, lalu buka aplikasi

Buka aplikasi lewat tautan rahasia dari langkah 1 dan kerjakan checklist di bawah. Jika semuanya lolos:

```bash
php artisan up
```

## Checklist setelah deploy

Gunakan satu akun admin, dua akun dari unit yang berbeda, dan satu periode uji yang disepakati. Beberapa langkah menyimpan data sungguhan, jadi catat dan kembalikan nilainya setelah selesai.

**Login**

- [ ] Akun unit bisa login dengan pilihan **User (Unit)**, dan admin dengan pilihan **Admin**.
- [ ] Akun unit tidak bisa login dengan pilihan **Admin**.
- [ ] Setelah 5 kali salah kata sandi, percobaan berikutnya ditolak sementara.
- [ ] `/register` menampilkan 404.
- [ ] Alamat yang tidak ada menampilkan halaman 404 biasa, bukan rincian error.
- [ ] Judul tab memuat nama aplikasi, dan tautan di halaman memakai `https://`.

**Laporan**

- [ ] Unit bisa menyimpan, mengubah, dan mengekspor satu laporan standar.
- [ ] Unit bisa menyimpan dan mengekspor data Kategori Khusus.
- [ ] Setelah admin menekan **Validasi** di dashboard, unit tidak bisa mengubah laporan bulan itu.
- [ ] Setelah admin menekan **Batalkan Validasi**, unit bisa mengubahnya lagi.

**Isolasi unit**

- [ ] Daftar laporan dan obat hanya menampilkan data unit yang login.
- [ ] Membuka `/obat/<id>` milik unit lain ditolak dengan 403.
- [ ] Akun unit yang membuka `/rekap/regional` atau `/admin/obat` ditolak dengan 403.
- [ ] Export dari akun unit hanya memuat unit itu.

**Obat**

- [ ] Unit bisa mengisi pemakaian lalu menekan **Simpan Rekapitulasi**, dan angkanya tetap ada setelah halaman dimuat ulang.
- [ ] Admin memilih unit dan mengubah satu angka. Pesan `Perubahan tersimpan otomatis.` muncul dan angkanya tetap ada setelah dimuat ulang.
- [ ] Pemakaian yang melebihi stok ditolak.
- [ ] **Tambah Stok Obat** menambah sisa stok.
- [ ] Setelah **Validasi Rekapitulasi**, isian bulan itu tidak bisa diubah. Setelah **Batalkan Validasi**, bisa lagi.

**Export, dibuka di Excel dan LibreOffice**

- [ ] Admin mengekspor rekapitulasi obat untuk dua bulan. Berkas berisi satu lembar per bulan.
- [ ] Di setiap lembar, dua baris judul dan kolom A sampai I (termasuk Stok Awal) tetap terlihat saat digulir. Panel dibekukan di sel `J3`.
- [ ] Stok awal bulan kedua sama dengan sisa stok bulan pertama.
- [ ] Export rekap Regional, BPJS, dan Kapitasi terbuka tanpa peringatan, dan totalnya cocok dengan halaman.
- [ ] Export rekap laporan dari dashboard terbuka tanpa peringatan.

## Rollback

Kembali ke versi lama berarti **memulihkan backup database dan kode bersama-sama**. Jangan memakai `migrate:rollback`, karena:

- Tabel `migrations` hanya mencatat sebagian migrasi lama, sehingga batch terakhir belum tentu sama dengan perubahan terakhir.
- Membatalkan migrasi menghapus kolom beserta isinya, misalnya `admin_id` (admin yang mencatat) dan `deleted_at` (penanda obat terhapus). Akibatnya, obat yang sudah dihapus muncul lagi.

Data yang masuk setelah backup akan hilang. Karena itu, putuskan rollback sebelum menjalankan `php artisan up`, selagi aplikasi masih tertutup.

1. Pastikan aplikasi tertutup dengan `php artisan down`.
2. Buat database **baru yang kosong**, lalu impor backup ke sana. Jangan mengimpor di atas database yang sudah dimigrasi, karena tabel baru akan tertinggal.

   ```bash
   mysql -u <pengguna> -p <database-baru> < <folder-backup>/simpelkes.sql
   ```

3. Kembalikan kode ke versi yang tercatat di `versi-lama.txt`:

   ```bash
   git checkout <tag-atau-commit-lama>
   ```

4. Kembalikan `.env` dari backup, lalu arahkan `DB_DATABASE` ke database baru.
5. Pasang ulang dependensi versi lama:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan optimize:clear
   ```

6. Uji login dan satu laporan, lalu jalankan `php artisan up`.

Simpan database yang gagal sampai penyebabnya diketahui.
