<?php

namespace App\Console\Commands;

use App\Support\PemeriksaIntegritas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CekIntegritasData extends Command
{
    protected $signature = 'data:cek-integritas
        {--perbaiki-yatim : Arsipkan obat yang hilang dan kosongkan rujukan ke akun/unit yang sudah tidak ada}';

    protected $description = 'Laporkan data ganda dan data yatim yang akan menggagalkan migrasi';

    public function handle(): int
    {
        if ($this->option('perbaiki-yatim') && ! $this->perbaikiYatim()) {
            return self::FAILURE;
        }

        $masalah = $this->laporkanDuplikat() + $this->laporkanYatim();

        if ($masalah === 0) {
            $this->info('Tidak ada data ganda atau data yatim.');

            return self::SUCCESS;
        }

        return self::FAILURE;
    }

    private function laporkanDuplikat(): int
    {
        $jumlah = 0;
        $pemeriksaan = PemeriksaIntegritas::KUNCI_REKAP + ['laporan_bulanan' => PemeriksaIntegritas::KUNCI_LAPORAN];

        foreach ($pemeriksaan as $tabel => $kolom) {
            $duplikat = PemeriksaIntegritas::duplikat($tabel, $kolom, abaikanNull: $tabel === 'laporan_bulanan');

            if ($duplikat->isEmpty()) {
                continue;
            }

            $jumlah += $duplikat->count();
            $this->warn("Data ganda di `$tabel`: {$duplikat->count()} kelompok. Pilih baris yang benar, lalu hapus sisanya secara manual.");
            $this->table(
                [...$kolom, 'jumlah_baris'],
                $duplikat->take(20)->map(fn ($baris) => array_map(fn ($nilai) => $nilai ?? '(total)', (array) $baris))->all()
            );
        }

        return $jumlah;
    }

    private function laporkanYatim(): int
    {
        $jumlah = 0;

        foreach (PemeriksaIntegritas::RELASI as [$tabel, $kolom, $induk]) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            $yatim = PemeriksaIntegritas::yatim($tabel, $kolom, $induk);
            $baris = $yatim->count();

            if ($baris === 0) {
                continue;
            }

            $jumlah += $baris;
            $contoh = $yatim->distinct()->orderBy($kolom)->limit(10)->pluck($kolom)->implode(', ');
            $this->warn("Data yatim di `$tabel.$kolom`: $baris baris merujuk `$induk` yang tidak ada (ID: $contoh).");
        }

        return $jumlah;
    }

    /**
     * Tidak ada baris riwayat yang dihapus. Obat yang hilang dibuatkan data arsip dengan
     * ID aslinya; rujukan akun dan unit dikosongkan, sama seperti aturan foreign key-nya.
     */
    private function perbaikiYatim(): bool
    {
        if (! Schema::hasColumn('obats', 'deleted_at')) {
            $this->error('Jalankan `php artisan migrate` dulu. Migrasi akan berhenti di tabel riwayat obat, lalu ulangi perintah ini.');

            return false;
        }

        DB::transaction(function () {
            $idHilang = PemeriksaIntegritas::yatim('rekapitulasi_obats', 'obat_id', 'obats')->distinct()->pluck('obat_id');

            foreach ($idHilang as $id) {
                $rekap = DB::table('rekapitulasi_obats')->where('obat_id', $id)->orderByDesc('tanggal')->first();

                DB::table('obats')->insert([
                    'id' => $id,
                    'nama_obat' => "OBAT TERHAPUS #$id",
                    'satuan' => '-',
                    'harga_satuan' => $rekap->harga_satuan ?? 0,
                    'unit_id' => DB::table('units')->where('id', $rekap->unit_id)->value('id'),
                    'keterangan' => 'Arsip otomatis: data obat asli sudah dihapus, riwayatnya masih ada.',
                    'created_at' => now(),
                    'updated_at' => now(),
                    'deleted_at' => now(),
                ]);
            }

            $dikosongkan = 0;

            foreach (PemeriksaIntegritas::RELASI as [$tabel, $kolom, $induk]) {
                if (in_array($induk, ['users', 'units', 'admins'], true)) {
                    $dikosongkan += PemeriksaIntegritas::yatim($tabel, $kolom, $induk)->update([$kolom => null]);
                }
            }

            $this->info("{$idHilang->count()} obat diarsipkan, $dikosongkan rujukan akun/unit dikosongkan.");
        });

        return true;
    }
}
