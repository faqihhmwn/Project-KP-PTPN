# Arsitektur dan keterbatasan

Dokumen ini untuk developer yang akan mengubah kode. Cara memasang aplikasi ada di [README](../README.md), dan cara deploy ada di [deploy.md](deploy.md).

## Alur sebuah permintaan

```mermaid
flowchart LR
    R[Route + middleware] --> Q[FormRequest + Policy]
    Q --> C[Controller]
    C --> S[Service]
    S --> K[KunciPeriode]
    S --> D[(Database)]
    C --> V[View Blade]
    C --> E[Export Excel]
```

Controller dibuat tipis. Aturan bisnis ada di `app/Services`, sehingga berlaku sama untuk unit dan admin.

## Akun dan hak akses

Ada dua guard dengan tabel yang terpisah:

| Guard | Tabel | Pengguna |
|---|---|---|
| `web` | `users` | Petugas unit; `unit_id` menentukan unitnya |
| `admin` | `admins` | Admin pusat |

Akses dijaga di tiga tempat:

- **Middleware `admin`** (`App\Http\Middleware\PastikanAdmin`) untuk halaman khusus admin. Tamu diarahkan ke login, akun unit mendapat 403.
- **Policy** untuk satu baris data. Aturannya ada di `App\Policies\DataUnitPolicy`: admin boleh semua, unit hanya data miliknya. `ObatPolicy`, `LaporanBulananPolicy`, dan `InputManualPolicy` mewarisinya. Pada dua policy terakhir, hanya admin yang boleh menghapus.
- **Trait `MembatasiAksesUnit`** untuk daftar dan export. `unitIdPengguna()` menolak akun tanpa unit, karena kelas export menganggap unit kosong sebagai "semua unit".

`App\Support\UrlKembali` menyaring `return_url`, sehingga tautan "Kembali" tidak bisa diarahkan ke situs lain.

## Laporan kesehatan

`App\Enums\JenisLaporan` adalah sumber tunggal jenis laporan. Nilainya sama dengan `kategori.id` di database, jadi **jangan diubah**. Route, menu samping, judul, dan nama controller diturunkan dari enum ini.

| Bagian | 15 laporan standar | Kategori Khusus |
|---|---|---|
| Isi data | Satu angka per subkategori | Satu baris per nama |
| Tabel | `laporan_bulanan` | `input_manual` |
| Controller | Turunan `LaporanBulananController` | `KategoriKhususController` |
| Export | `LaporanBulananExport` | `LaporanKategoriKhususExport` |
| View | `laporan/standar`, `admin/laporan/standar` | `laporan/kategori-khusus`, `admin/laporan/kategori-khusus` |

`LaporanKesehatanRekapExport` menggabungkan semua jenis laporan dan diunduh dari dashboard.

**Menambah laporan standar baru:**

1. Tambahkan kategori dan subkategorinya di `KategoriSeeder` dan `SubKategoriSeeder`. Untuk produksi, tambahkan lewat migrasi atau secara manual, karena seeder tidak boleh dijalankan di sana.
2. Tambahkan case di `JenisLaporan` dengan nilai yang sama dengan ID kategorinya.
3. Buat controller bernama `{Case}Controller` di `app/Http/Controllers/Laporan`. Isinya cukup konstanta `JENIS`, seperti `PenyakitController`.
4. Periksa apakah `LaporanKesehatanRekapExport` perlu ikut diubah, karena tata letaknya tetap.
5. Tambahkan jenis barunya ke daftar `LAPORAN` di `tests/Pest.php`.

## Obat dan stok

Semua perubahan stok lewat `App\Services\StokObatService`. Angka stok dan biaya dari browser diabaikan.

- **Stok awal bulan** = stok saat obat didaftarkan + semua penerimaan − semua pemakaian sebelum bulan itu (`Obat::stokAwalUntuk()`).
- **Pemakaian melebihi stok ditolak**, diperiksa hari demi hari sampai bulan-bulan berikutnya. Data lama yang sudah minus tetap bisa dikoreksi.
- **Harga dicatat saat obat dipakai** (`rekapitulasi_obats.harga_satuan`), sehingga perubahan harga tidak mengubah biaya bulan lalu.
- **Baris obat dikunci selama transaksi**, sehingga dua orang tidak bisa memakai sisa stok yang sama.

| Kelas atau tabel | Peran |
|---|---|
| `App\Support\RekapObatSebulan` | Rekap satu obat selama satu bulan; dipakai halaman dan export |
| `App\Exports\ObatExport` | Membagi rentang tanggal menjadi satu lembar per bulan |
| `App\Exports\ObatBulananSheet` | Menyusun satu lembar |
| `App\Models\RiwayatStokObat` | Catatan setiap perubahan stok; hanya ditambah, tidak pernah diubah |

Obat memakai `SoftDeletes`. Obat yang dihapus hilang dari daftar, tetapi riwayatnya tetap muncul di analisis dan export.

Pencatat transaksi disimpan di dua kolom, `user_id` untuk akun unit dan `admin_id` untuk admin, karena kedua jenis akun ada di tabel berbeda.

Saat admin menambah obat, obat itu dibuat di semua unit yang belum memilikinya, ditambah satu data induk tanpa unit. Mengubah atau menghapus obat hanya berlaku untuk obat yang dipilih.

View di `resources/views/obat` dipakai unit dan admin. Awalan nama route-nya ada di variabel `$rute`, yang diisi oleh `AppServiceProvider`.

## Kunci periode

`App\Services\KunciPeriode` menentukan apakah data obat dan laporan masih boleh diubah. Kunci juga berlaku untuk admin: validasi harus dibatalkan dulu.

| Data | Model | Cakupan kunci |
|---|---|---|
| Obat | `RekapitulasiValidasiGlobal` | Satu bulan untuk semua unit |
| Laporan | `LaporanApproval` | Per unit, jenis laporan, dan bulan |

Perubahan obat di bulan yang masih terbuka juga ditolak jika menggeser stok bulan berikutnya yang sudah dikunci.

Rekap biaya memiliki kunci sendiri, yaitu kolom `validasi` pada baris total bulan itu. Kunci ini diperiksa oleh `RekapBiayaService`.

## Rekap biaya

`App\Services\RekapBiayaService` melayani rekap Regional, BPJS, dan Kapitasi lewat `regional()`, `bpjs()`, dan `kapitasi()`. Ketiga controller mewarisi `RekapBiayaController`, dan ketiga export mewarisi `RekapTahunanExport`.

Setiap bulan disimpan sebagai satu baris per kategori ditambah satu baris total. Baris total memakai kategori `NULL`.

Saldo Kapitasi dihitung berjalan: saldo bulan lalu + dana masuk − total pembayaran.

## Kelas pembantu

| Kelas atau lokasi | Kegunaan |
|---|---|
| `App\Support\NamaBulan` | Nama bulan Bahasa Indonesia untuk view, export, dan nama berkas |
| `App\Support\PemeriksaIntegritas` | Mencari data ganda dan data yatim; dipakai migrasi dan `data:cek-integritas` |
| `App\Support\SkemaDasar` | Membuat tabel hanya jika belum ada, dan mencegah rollback menghapus tabel dasar yang berisi data |
| `resources/views/layouts/admin-lte` | Kerangka halaman aplikasi |
| `resources/views/layouts/app.blade.php`, `guest.blade.php` | Kerangka halaman profil dan login (Tailwind) |

## Catatan skema database

- **Migrasi harus aditif.** Tabel `migrations` di produksi hanya mencatat sebagian migrasi lama karena banyak tabel dibuat manual. Migrasi baru harus aman dijalankan di database kosong maupun database lama. Jangan mengubah migrasi yang sudah dirilis atau menghapus tabel produksi.
- **Kunci unik memakai kolom virtual.** Baris total bernilai `NULL`, dan kunci unik MariaDB menganggap setiap `NULL` berbeda. Karena itu, kolom virtual `kunci_bulan` dan `kunci_kategori` mengubah `NULL` menjadi 0 dengan `COALESCE(..., 0)`. Kolom ini ada di tiga tabel rekap (`rekap_biaya_kesehatans`, `rekap_bpjs_iurans`, `rekap_dana_kapitasis`). `biaya_tersedias` hanya memakai `kunci_kategori`, dan `sisa_saldo_kapitasis` hanya memakai `kunci_bulan`.
- **Tabel `validations` tidak dipakai kode.** Tabel ini tidak dibuat di instalasi baru dan dibiarkan di produksi.
- **Ejaan data master dipertahankan** sesuai data asli, misalnya `CEROSIS HEPATIS`. Memperbaikinya di seeder saja membuat instalasi baru berbeda dari produksi.
- **Kolom `laporan_bulanan.bulan` bertipe teks**, sehingga pengurutannya memakai `CAST`.

## Kompatibilitas database

Aplikasi dan tesnya sudah diverifikasi di SQLite dan MariaDB 10.11. **MySQL 8 belum diuji.** Jika server produksi memakai MySQL 8, jalankan migrasi pada salinan database dan seluruh tes di sana sebelum deploy.

## Keterbatasan yang diketahui

Belum dikerjakan dan perlu keputusan terpisah:

1. Belum ada tombol untuk membatalkan validasi rekap BPJS, Kapitasi, dan Regional.
2. Admin belum memiliki halaman ganti kata sandi. Halaman profil hanya melayani akun unit.
3. Belum ada cara mengoreksi penerimaan obat yang salah ketik. Kiriman kedua di tanggal yang sama selalu menambah jumlah sebelumnya.
4. Kolom "Jumlah Masuk" di export analisis obat selalu kosong, karena tabel `rekapitulasi_obats` tidak menyimpan data itu.
5. Rekap obat lama tanpa harga tercatat bernilai Rp 0 di export, sedangkan layar memperkirakannya dengan harga obat saat ini.
6. Zona waktu aplikasi masih `UTC` (`config/app.php`). Jam yang ditampilkan 7 jam lebih lambat dari WIB, dan antara pukul 00.00 dan 06.59 WIB aplikasi masih memakai tanggal kemarin. Sebelum diubah, perlu diputuskan perlakuan untuk waktu yang sudah tersimpan.
