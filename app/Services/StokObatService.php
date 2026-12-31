<?php

namespace App\Services;

use App\Exceptions\OperasiDitolakException;
use App\Exceptions\PeriodeTerkunciException;
use App\Models\Admin;
use App\Models\Obat;
use App\Models\PenerimaanObat;
use App\Models\RekapitulasiObat;
use App\Models\RiwayatStokObat;
use App\Models\User;
use App\Support\RekapObatSebulan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Semua perubahan stok obat lewat kelas ini.
 *
 * Stok awal, sisa stok, dan biaya selalu dihitung di sini dari data tersimpan; angka hasil
 * hitungan browser tidak dipakai. Baris obat dikunci selama transaksi, sehingga dua orang
 * yang menyimpan bersamaan tidak bisa sama-sama memakai sisa stok yang sama.
 */
class StokObatService
{
    public function __construct(private KunciPeriode $kunci) {}

    public function buatObat(array $data, ?int $unitId): Obat
    {
        return DB::transaction(function () use ($data, $unitId) {
            $obat = Obat::create([...$data, 'unit_id' => $unitId, 'stok_sisa' => $data['stok_awal']]);

            $this->catatRiwayat($obat, RiwayatStokObat::STOK_AWAL, now()->toDateString(), 0, $obat->stok_awal, 0, $obat->stok_awal);

            return $obat;
        });
    }

    /**
     * Simpan pemakaian harian. Seluruh kiriman dibatalkan jika satu baris saja ditolak.
     *
     * @param  array<int, array{obat_id: int, tanggal: string, jumlah_keluar: int}>  $baris
     */
    public function catatPemakaian(array $baris): void
    {
        // pluck() memakai baris terakhir jika obat dan tanggal yang sama dikirim dua kali
        $perObat = collect($baris)->groupBy('obat_id')->map(fn ($baris) => $baris->pluck('jumlah_keluar', 'tanggal'));

        DB::transaction(function () use ($perObat) {
            $perObat->flatMap(fn ($jumlah) => $jumlah->keys())
                ->map(fn ($tanggal) => substr($tanggal, 0, 7))
                ->unique()
                ->each(fn ($periode) => $this->kunci->pastikanObatTerbuka((int) substr($periode, 5), (int) substr($periode, 0, 4)));

            $kekurangan = [];

            foreach ($this->kunciObat($perObat->keys()->all()) as $obat) {
                $kekurangan[] = $this->simpanPemakaianObat($obat, $perObat[$obat->id]);
            }

            if ($kekurangan = array_filter($kekurangan)) {
                throw ValidationException::withMessages(['stok' => implode(' ', array_slice($kekurangan, 0, 5))]);
            }
        }, 3);
    }

    /**
     * Tambah stok masuk. Penerimaan kedua di tanggal yang sama menambah jumlah sebelumnya.
     */
    public function catatPenerimaan(int $obatId, string $tanggal, int $jumlah): PenerimaanObat
    {
        return DB::transaction(function () use ($obatId, $tanggal, $jumlah) {
            $this->kunci->pastikanObatTerbuka((int) substr($tanggal, 5, 2), (int) substr($tanggal, 0, 4));

            $obat = $this->kunciObat([$obatId])->first();

            $penerimaan = PenerimaanObat::firstOrNew([
                'obat_id' => $obat->id,
                'unit_id' => $obat->unit_id,
                'tanggal_masuk' => $tanggal,
            ]);
            $sebelum = (int) $penerimaan->jumlah_masuk;
            $penerimaan->fill(['jumlah_masuk' => $sebelum + $jumlah, ...$this->pencatat()])->save();

            $awal = $this->awalBulan($tanggal);
            $this->susunUlangStok($obat, $awal, $this->rekapSejak($obat, $awal), [$tanggal => $jumlah]);
            $this->catatRiwayat($obat, RiwayatStokObat::PENERIMAAN, $tanggal, $sebelum, $sebelum + $jumlah, $obat->stok_sisa - $jumlah, $obat->stok_sisa);

            return $penerimaan;
        }, 3);
    }

    /**
     * Rekap satu bulan untuk banyak obat dengan jumlah query tetap (empat), berapa pun obatnya.
     *
     * @param  Collection<int, Obat>  $obats
     * @return Collection<int, RekapObatSebulan> per ID obat, urut seperti $obats
     */
    public function rekapSebulan(Collection $obats, int $bulan, int $tahun): Collection
    {
        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $awalBerikutnya = Carbon::parse($awal)->addMonth()->toDateString();

        $sebulan = fn (string $model, string $kolomTanggal) => $model::whereIn('obat_id', $obats->pluck('id'))
            ->where($kolomTanggal, '>=', $awal)
            ->where($kolomTanggal, '<', $awalBerikutnya)
            ->orderBy($kolomTanggal)
            ->get()
            ->toBase()
            ->groupBy('obat_id');

        $stokAwal = Obat::stokAwalUntuk($obats, $bulan, $tahun);
        $pemakaian = $sebulan(RekapitulasiObat::class, 'tanggal');
        $penerimaan = $sebulan(PenerimaanObat::class, 'tanggal_masuk');

        return $obats->toBase()->mapWithKeys(fn (Obat $obat) => [$obat->id => new RekapObatSebulan(
            $obat,
            $stokAwal[$obat->id],
            $pemakaian->get($obat->id, collect())
                ->where('unit_id', $obat->unit_id)
                ->keyBy(fn ($baris) => substr($baris->tanggal, 0, 10)),
            $penerimaan->get($obat->id, collect())
                ->where('unit_id', $obat->unit_id)
                ->groupBy(fn ($baris) => substr($baris->tanggal_masuk, 0, 10))
                ->map(fn ($baris) => (int) $baris->sum('jumlah_masuk')),
        )]);
    }

    /**
     * Pemakaian satu obat selama satu bulan, hanya hari yang ada pemakaiannya.
     */
    public function pemakaianSebulan(Obat $obat, int $bulan, int $tahun): Collection
    {
        return RekapitulasiObat::where('obat_id', $obat->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where('jumlah_keluar', '>', 0)
            ->orderBy('tanggal')
            ->get();
    }

    /**
     * Jumlah, biaya, dan waktu input terakhir satu obat untuk satu bulan.
     *
     * @return array{jumlah: int, biaya: float, inputTerakhir: ?Carbon}
     */
    public function ringkasanPemakaian(Obat $obat, Carbon $bulan): array
    {
        $rekap = RekapitulasiObat::where('obat_id', $obat->id)
            ->where('tanggal', '>=', $bulan->copy()->startOfMonth()->toDateString())
            ->where('tanggal', '<', $bulan->copy()->startOfMonth()->addMonth()->toDateString())
            ->get();

        return [
            'jumlah' => $rekap->sum('jumlah_keluar'),
            'biaya' => $rekap->sum(fn ($baris) => $baris->jumlah_keluar * $obat->hargaPada($baris)),
            'inputTerakhir' => $rekap->max('created_at'),
        ];
    }

    /**
     * @param  Collection<string, int>  $jumlahPerTanggal
     * @return string|null pesan kekurangan stok
     */
    private function simpanPemakaianObat(Obat $obat, Collection $jumlahPerTanggal): ?string
    {
        $awal = $this->awalBulan($jumlahPerTanggal->keys()->min());
        $rekap = $this->rekapSejak($obat, $awal);
        $perubahan = [];
        $adaIsian = false;

        foreach ($jumlahPerTanggal->sortKeys() as $tanggal => $jumlah) {
            $jumlah = (int) $jumlah;
            $baris = $rekap->get($tanggal);
            $sebelum = $baris?->jumlah_keluar ?? 0;

            // Rekap lama dari admin belum punya harga; dilengkapi saat disimpan ulang
            $hargaKosong = $jumlah > 0 && $baris?->harga_satuan === null;

            if ($baris && $sebelum === $jumlah && ! $hargaKosong) {
                continue;
            }

            // Pemakaian yang sudah tercatat tetap memakai harga lamanya walau harga obat berubah
            $harga = $obat->hargaPada($baris);

            $baris ??= new RekapitulasiObat([
                'obat_id' => $obat->id,
                'unit_id' => $obat->unit_id,
                'tanggal' => $tanggal,
                'bulan' => (int) substr($tanggal, 5, 2),
                'tahun' => (int) substr($tanggal, 0, 4),
            ]);
            $baris->fill([
                'jumlah_keluar' => $jumlah,
                'harga_satuan' => $harga,
                'total_biaya' => round($jumlah * $harga, 2),
                ...$this->pencatat(),
            ]);

            $rekap->put($tanggal, $baris);
            $adaIsian = true;

            if ($sebelum !== $jumlah) {
                $perubahan[$tanggal] = [$sebelum, $jumlah];
            }
        }

        if (! $adaIsian) {
            return null;
        }

        $kekurangan = $this->susunUlangStok($obat, $awal, $rekap, array_map(fn ($nilai) => $nilai[0] - $nilai[1], $perubahan));

        if ($kekurangan) {
            return $kekurangan;
        }

        $stok = $obat->stok_sisa + array_sum(array_map(fn ($nilai) => $nilai[1] - $nilai[0], $perubahan));

        foreach ($perubahan as $tanggal => [$sebelum, $sesudah]) {
            $stokSesudah = $stok + $sebelum - $sesudah;
            $this->catatRiwayat($obat, RiwayatStokObat::PEMAKAIAN, $tanggal, $sebelum, $sesudah, $stok, $stokSesudah);
            $stok = $stokSesudah;
        }

        return null;
    }

    /**
     * Hitung ulang stok hari demi hari mulai awal bulan, termasuk bulan-bulan berikutnya,
     * lalu simpan `stok_awal` (stok pembuka bulan itu) dan `sisa_stok` (stok akhir hari itu).
     *
     * @param  Collection<string, RekapitulasiObat>  $rekap  baris per tanggal, termasuk yang belum disimpan
     * @param  array<string, int>  $selisih  dampak perubahan ini terhadap stok, per tanggal
     * @return string|null pesan kekurangan stok; tidak ada yang disimpan jika terisi
     */
    private function susunUlangStok(Obat $obat, string $awal, Collection $rekap, array $selisih): ?string
    {
        $terkunci = $this->pastikanBulanTerkunciTidakTerdampak($awal, $selisih);

        $masuk = PenerimaanObat::where('obat_id', $obat->id)
            ->where('unit_id', $obat->unit_id)
            ->where('tanggal_masuk', '>=', $awal)
            ->get()
            ->groupBy(fn ($penerimaan) => substr($penerimaan->tanggal_masuk, 0, 10))
            ->map(fn ($penerimaan) => (int) $penerimaan->sum('jumlah_masuk'));

        $stok = (int) $obat->stokAwal((int) substr($awal, 5, 2), (int) substr($awal, 0, 4));
        $bulanBerjalan = null;
        $stokPembuka = $stok;
        $totalSelisih = 0;

        foreach ($rekap->keys()->merge($masuk->keys())->unique()->sort() as $tanggal) {
            if ($bulanBerjalan !== substr($tanggal, 0, 7)) {
                $bulanBerjalan = substr($tanggal, 0, 7);
                $stokPembuka = $stok;
            }

            $baris = $rekap->get($tanggal);
            $stok += $masuk->get($tanggal, 0) - ($baris?->jumlah_keluar ?? 0);
            $totalSelisih += $selisih[$tanggal] ?? 0;

            // Data lama bisa saja sudah minus. Yang ditolak hanya perubahan yang memperburuknya,
            // supaya koreksi yang mengurangi pemakaian tetap bisa disimpan.
            if ($stok < 0 && $totalSelisih < 0) {
                return sprintf(
                    'Stok %s tidak mencukupi pada %s (kurang %d %s).',
                    $obat->nama_obat,
                    Carbon::parse($tanggal)->locale('id')->translatedFormat('j F Y'),
                    abs($stok),
                    $obat->satuan
                );
            }

            $baris?->fill(['stok_awal' => $stokPembuka, 'sisa_stok' => $stok]);
        }

        $this->simpanRekap($rekap->reject(fn ($baris, $tanggal) => $terkunci->contains(substr($tanggal, 0, 7).'-01')));
        $obat->update(['stok_sisa' => $stok]);

        return null;
    }

    /**
     * Perubahan di bulan terbuka menggeser stok pembuka semua bulan sesudahnya. Jika salah
     * satunya sudah divalidasi, perubahan ditolak karena angka yang disahkan akan ikut berubah.
     *
     * @return Collection<int, string> tanggal awal bulan yang terkunci
     */
    private function pastikanBulanTerkunciTidakTerdampak(string $awal, array $selisih): Collection
    {
        $terkunci = $this->kunci->awalBulanObatTerkunciSetelah($awal);

        foreach ($terkunci as $awalTerkunci) {
            $dampak = array_sum(array_filter($selisih, fn ($tanggal) => $tanggal < $awalTerkunci, ARRAY_FILTER_USE_KEY));

            if ($dampak !== 0) {
                $periode = $this->kunci->namaPeriode((int) substr($awalTerkunci, 5, 2), (int) substr($awalTerkunci, 0, 4));

                throw new PeriodeTerkunciException(
                    "Perubahan ini menggeser stok $periode yang sudah divalidasi. Batalkan validasi $periode terlebih dahulu."
                );
            }
        }

        return $terkunci;
    }

    private function simpanRekap(Collection $rekap): void
    {
        [$lama, $baru] = $rekap->partition(fn ($baris) => $baris->exists);

        $lama->each(fn ($baris) => $baris->save());

        // Satu bulan bisa ribuan baris baru, jadi disisipkan sekaligus
        $waktu = now()->toDateTimeString();
        $baru->map(fn ($baris) => [...$baris->getAttributes(), 'created_at' => $waktu, 'updated_at' => $waktu])
            ->chunk(500)
            ->each(fn ($potongan) => RekapitulasiObat::insert($potongan->values()->all()));
    }

    /**
     * @return Collection<string, RekapitulasiObat> per tanggal Y-m-d
     */
    private function rekapSejak(Obat $obat, string $awal): Collection
    {
        return RekapitulasiObat::where('obat_id', $obat->id)
            ->where('unit_id', $obat->unit_id)
            ->where('tanggal', '>=', $awal)
            ->get()
            ->keyBy(fn ($baris) => substr($baris->tanggal, 0, 10))
            ->toBase();
    }

    /**
     * Diurutkan berdasarkan ID agar dua kiriman bersamaan tidak saling menunggu (deadlock).
     */
    private function kunciObat(array $ids): Collection
    {
        $obats = Obat::whereKey($ids)->whereNotNull('unit_id')->orderBy('id')->lockForUpdate()->get();

        if ($obats->count() !== count($ids)) {
            throw new OperasiDitolakException('Obat tidak ditemukan atau sudah dihapus. Muat ulang halaman, lalu coba lagi.');
        }

        return $obats;
    }

    private function awalBulan(string $tanggal): string
    {
        return substr($tanggal, 0, 7).'-01';
    }

    private function catatRiwayat(Obat $obat, string $jenis, string $tanggal, int $sebelum, int $sesudah, int $stokSebelum, int $stokSesudah): void
    {
        RiwayatStokObat::create([
            'obat_id' => $obat->id,
            'unit_id' => $obat->unit_id,
            'jenis' => $jenis,
            'tanggal' => $tanggal,
            'jumlah_sebelum' => $sebelum,
            'jumlah_sesudah' => $sesudah,
            'stok_sebelum' => $stokSebelum,
            'stok_sesudah' => $stokSesudah,
            ...$this->pencatat(),
        ]);
    }

    /**
     * @return array{user_id: int|null, admin_id: int|null}
     */
    private function pencatat(): array
    {
        $akun = Auth::user();

        return [
            'user_id' => $akun instanceof User ? $akun->id : null,
            'admin_id' => $akun instanceof Admin ? $akun->id : null,
        ];
    }
}
