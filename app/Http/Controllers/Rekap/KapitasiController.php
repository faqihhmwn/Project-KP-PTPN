<?php

namespace App\Http\Controllers\Rekap;

use App\Http\Requests\Rekap\RekapKapitasiRequest;
use App\Services\RekapBiayaService;
use App\Http\Controllers\Controller;
use App\Models\Bulan;
use App\Models\KategoriKapitasi;
use App\Models\RekapDanaKapitasi;
use App\Models\DanaMasuk;
use App\Models\SisaSaldoKapitasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KapitasiController extends Controller
{
    public function index(Request $request)
    {
        $tahun = range(date('Y'), 2000);
        $selectedTahun = $request->tahun ?? null;
        $selectedBulan = $request->bulan ?? null;

        $bulan = Bulan::orderBy('id')->get();
        $kategori = KategoriKapitasi::orderBy('id')->get();

        $grouped = [];
        $annualTotals = [];

        // Inisialisasi annualTotals untuk semua kategori dan total keseluruhan
        foreach ($kategori as $k) {
            $annualTotals[$k->id] = 0;
        }
        $annualTotals['all_kategoris_total'] = 0;

        if ($selectedTahun) {
            $rawData = RekapDanaKapitasi::with(['kategoriKapitasi', 'bulan'])
                ->where('tahun', $selectedTahun)
                ->get();

            foreach ($rawData as $row) {
                $bulanId = $row->bulan_id;
                $kategoriId = $row->kategori_kapitasi_id;

                $totalDanaMasuk = DanaMasuk::where('tahun', $selectedTahun)
                    ->where('bulan_id', $bulanId)
                    ->value('total_dana_masuk');

                if (!isset($grouped[$bulanId])) {
                    $grouped[$bulanId] = [
                        'id' => $row->id,
                        'bulan_id' => $bulanId,
                        'bulan' => $row->bulan->nama,
                        'tahun' => $row->tahun,
                        'validasi' => false,
                        'kategori' => [],
                        'total_biaya_kapitasi' => 0,
                        'total_dana_masuk' => $totalDanaMasuk
                    ];
                }

                if ($kategoriId === null) {
                    // Status validasi hanya disimpan di baris total
                    $grouped[$bulanId]['validasi'] = $row->validasi;
                    $grouped[$bulanId]['total_biaya_kapitasi'] = $row->total_biaya_kapitasi;
                    $annualTotals['all_kategoris_total'] += $row->total_biaya_kapitasi;
                } else {
                    $grouped[$bulanId]['kategori'][$kategoriId] = $row->total_biaya_kapitasi;
                    $annualTotals[$kategoriId] += $row->total_biaya_kapitasi;
                }

                // Penting: Setelah loop selesai, urutkan $grouped berdasarkan bulan_id
            }
            ksort($grouped);
            $annualTotals['total_dana_masuk'] = DanaMasuk::where('tahun', $selectedTahun)->sum('total_dana_masuk');
        }

        $saldoAwalTahun = SisaSaldoKapitasi::where('tahun', $selectedTahun)
            ->whereNull('bulan_id')
            ->value('saldo_awal_tahun') ?? 0;

        $sisaSaldoPerBulan = [];
        $previousSaldo = $saldoAwalTahun;
        $saldoSaatIni = 0;

        if ($selectedTahun) {
            foreach ($bulan as $b) {
                $bulanId = $b->id;

                $totalDanaMasuk = DanaMasuk::where('tahun', $selectedTahun)
                    ->where('bulan_id', $bulanId)
                    ->value('total_dana_masuk') ?? 0;

                $totalBiayaKapitasi = RekapDanaKapitasi::where('tahun', $selectedTahun)
                    ->where('bulan_id', $bulanId)
                    ->whereNull('kategori_kapitasi_id')
                    ->value('total_biaya_kapitasi') ?? 0;

                $sisaSaldo = $previousSaldo + $totalDanaMasuk - $totalBiayaKapitasi;

                $sisaSaldoPerBulan[] = [
                    'nama_bulan' => $b->nama,
                    'sisa_saldo' => $sisaSaldo,
                ];

                $previousSaldo = $sisaSaldo;
            }

            $saldoSaatIni = $previousSaldo;
        }
        return view('rekap.kapitasi', compact('bulan', 'tahun', 'selectedTahun', 'selectedBulan', 'kategori', 'grouped', 'annualTotals', 'saldoAwalTahun', 'saldoSaatIni', 'sisaSaldoPerBulan'));
    }

    public function store(RekapKapitasiRequest $request)
    {
        $tahun = $request->integer('tahun');
        $bulan_id = $request->integer('bulan_id');

        DB::transaction(function () use ($request, $tahun, $bulan_id) {
            RekapBiayaService::kapitasi()->simpan($tahun, $bulan_id, $request->nilai());
            $this->simpanDanaMasuk($request, $tahun, $bulan_id);
        });

        return redirect()->route('rekap.kapitasi.index', ['tahun' => $tahun, 'bulan' => $bulan_id])
            ->with('success', 'Data berhasil disimpan.');
    }

    public function update(RekapKapitasiRequest $request, int $tahun, int $bulan_id)
    {
        DB::transaction(function () use ($request, $tahun, $bulan_id) {
            RekapBiayaService::kapitasi()->ubah($tahun, $bulan_id, $request->nilai());
            $this->simpanDanaMasuk($request, $tahun, $bulan_id);
        });

        return redirect()->route('rekap.kapitasi.index', ['tahun' => $tahun, 'bulan' => $bulan_id])
            ->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(int $tahun, int $bulan_id)
    {
        DB::transaction(function () use ($tahun, $bulan_id) {
            RekapBiayaService::kapitasi()->hapus($tahun, $bulan_id);
            DanaMasuk::where('tahun', $tahun)->where('bulan_id', $bulan_id)->delete();
        });

        return redirect()->route('rekap.kapitasi.index', ['tahun' => $tahun])
            ->with('success', 'Semua data untuk bulan ini berhasil dihapus.');
    }

    public function validateRekap(int $tahun, int $bulan_id)
    {
        RekapBiayaService::kapitasi()->validasi($tahun, $bulan_id);

        return redirect()->route('rekap.kapitasi.index', ['tahun' => $tahun, 'bulan' => $bulan_id])
            ->with('success', 'Data berhasil divalidasi.');
    }

    public function updateSaldoAwal(Request $request, $tahun)
    {
        $request->merge([
            'saldo_awal_tahun' => str_replace('.', '', $request->saldo_awal_tahun),
        ]);

        $request->validate([
            'saldo_awal_tahun' => 'required|integer|min:0|max:999999999999999',
        ]);

        SisaSaldoKapitasi::updateOrCreate(
            ['tahun' => $tahun],
            [
                'bulan_id' => null,
                'saldo_awal_tahun' => $request->saldo_awal_tahun
            ]
        );

        return redirect()
            ->route('rekap.kapitasi.index', ['tahun' => $tahun])
            ->with('success', 'Saldo awal tahun berhasil diperbarui.');
    }

    private function simpanDanaMasuk(RekapKapitasiRequest $request, int $tahun, int $bulanId): void
    {
        DanaMasuk::updateOrCreate(
            ['tahun' => $tahun, 'bulan_id' => $bulanId],
            ['total_dana_masuk' => $request->integer('total_dana_masuk')]
        );
    }
}
