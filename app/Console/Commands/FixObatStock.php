<?php

namespace App\Console\Commands;

use App\Models\Obat;
use App\Models\PenerimaanObat;
use App\Models\RekapitulasiObat;
use Illuminate\Console\Command;

class FixObatStock extends Command
{
    protected $signature = 'obat:fix-stock {--dry-run : Tampilkan selisih tanpa menyimpan}';

    protected $description = 'Hitung ulang stok_sisa dari stok awal, penerimaan, dan pemakaian obat';

    public function handle(): int
    {
        $diperbaiki = 0;

        foreach (Obat::orderBy('id')->lazy() as $obat) {
            $masuk = PenerimaanObat::where('obat_id', $obat->id)->where('unit_id', $obat->unit_id)->sum('jumlah_masuk');
            $keluar = RekapitulasiObat::where('obat_id', $obat->id)->where('unit_id', $obat->unit_id)->sum('jumlah_keluar');
            $stokSisa = $obat->stok_awal + $masuk - $keluar;

            if ($obat->stok_sisa === $stokSisa) {
                continue;
            }

            $this->line("{$obat->nama_obat} (#{$obat->id}): ".($obat->stok_sisa ?? 'kosong')." -> $stokSisa");
            $diperbaiki++;

            if (! $this->option('dry-run')) {
                $obat->update(['stok_sisa' => $stokSisa]);
            }
        }

        $this->info($this->option('dry-run')
            ? "$diperbaiki obat perlu diperbaiki. Belum ada yang disimpan."
            : "$diperbaiki obat diperbaiki.");

        return self::SUCCESS;
    }
}
