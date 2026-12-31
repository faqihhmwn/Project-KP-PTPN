<?php

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * Jenis laporan kesehatan. Nilainya sama dengan `kategori.id` di database,
 * jadi jangan diubah: data laporan yang sudah tersimpan merujuk ke angka ini.
 */
enum JenisLaporan: int
{
    case Kependudukan = 1;
    case Penyakit = 2;
    case Opname = 3;
    case PenyakitKronis = 4;
    case KonsultasiKlinik = 5;
    case CutiSakit = 6;
    case PesertaKb = 7;
    case MetodeKb = 8;
    case Kehamilan = 9;
    case Imunisasi = 10;
    case Kematian = 11;
    case KlaimAsuransi = 12;
    case KecelakaanKerja = 13;
    case SakitBerkepanjangan = 14;
    case AbsensiDokterHonorer = 15;

    /** Dicatat per nama di `input_manual`, bukan per jumlah seperti jenis lainnya. */
    case KategoriKhusus = 21;

    /**
     * Potongan URL dan nama route, misalnya `penyakit-kronis`.
     */
    public function slug(): string
    {
        return Str::kebab($this->name);
    }

    public function judul(): string
    {
        return match ($this) {
            self::PesertaKb => 'Peserta KB',
            self::MetodeKb => 'Metode KB',
            default => Str::headline($this->name),
        };
    }

    /**
     * Controller jenis ini. Namanya mengikuti nama case, misalnya `PenyakitKronisController`.
     *
     * @return class-string
     */
    public function controller(): string
    {
        return "App\\Http\\Controllers\\Laporan\\{$this->name}Controller";
    }

    public function route(string $aksi, mixed $parameter = []): string
    {
        return route("laporan.{$this->slug()}.$aksi", $parameter);
    }
}
