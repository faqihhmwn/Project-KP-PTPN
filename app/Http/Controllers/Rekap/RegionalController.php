<?php

namespace App\Http\Controllers\Rekap;

use App\Http\Requests\Rekap\RekapRegionalRequest;
use App\Services\RekapBiayaService;
use App\Http\Requests\Rekap\BiayaTersediaRequest;
use App\Http\Controllers\Controller;
use App\Models\Bulan;
use App\Models\KategoriBiaya;
use App\Models\RekapBiayaKesehatan;
use App\Models\BiayaTersedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegionalController extends Controller
{
    public function index(Request $request)
    {
        $tahun = range(date('Y'), 2000);
        $selectedTahun = $request->tahun ?? null;
        $selectedBulan = $request->bulan ?? null;

        $bulan = Bulan::orderBy('id')->get();
        $kategori = KategoriBiaya::orderBy('id')->get();

        $grouped = [];
        $annualTotals = [];

        // Inisialisasi annualTotals untuk semua kategori dan total keseluruhan
        foreach ($kategori as $k) {
            $annualTotals[$k->id] = 0;
        }
        $annualTotals['all_kategoris_total'] = 0;

        if ($selectedTahun) {
            $rawData = RekapBiayaKesehatan::with(['kategoriBiaya', 'bulan'])
                ->where('tahun', $selectedTahun)
                ->get();

            foreach ($rawData as $row) {
                $bulanId = $row->bulan_id;
                $kategoriId = $row->kategori_biaya_id;

                if (!isset($grouped[$bulanId])) {
                    $grouped[$bulanId] = [
                        'id' => $row->id,
                        'bulan_id' => $bulanId,
                        'bulan' => $row->bulan->nama,
                        'tahun' => $row->tahun,
                        'validasi' => false,
                        'kategori' => [],
                        'total_biaya_kesehatan' => 0
                    ];
                }

                if ($kategoriId === null) {
                    // Status validasi hanya disimpan di baris total
                    $grouped[$bulanId]['validasi'] = $row->validasi;
                    // --- LOKASI PERUBAHAN PERTAMA ---
                    // Mengambil data untuk 'total_biaya_kesehatan' dari kolom 'total_biaya_kesehatan'
                    $grouped[$bulanId]['total_biaya_kesehatan'] = $row->total_biaya_kesehatan;
                    $annualTotals['all_kategoris_total'] += $row->total_biaya_kesehatan;
                } else {
                    $grouped[$bulanId]['kategori'][$kategoriId] = $row->total_biaya_kesehatan;
                    $annualTotals[$kategoriId] += $row->total_biaya_kesehatan;
                }
            }
            // Penting: Setelah loop selesai, urutkan $grouped berdasarkan bulan_id
            ksort($grouped);
        }

        $biayaTersedia = [];
        foreach ($kategori as $k) {
            $biayaTersedia[$k->id] = 0;
        }
        $biayaTersedia['all_kategoris_total'] = 0;

        if ($selectedTahun) {
            $rawBiayaTersedia = BiayaTersedia::where('tahun', $selectedTahun)->get();
            foreach ($rawBiayaTersedia as $bt) {
                if ($bt->kategori_biaya_id === null) {
                    $biayaTersedia['all_kategoris_total'] = $bt->total_tersedia;
                } else {
                    $biayaTersedia[$bt->kategori_biaya_id] = $bt->total_tersedia;
                }
            }
        }
        return view('rekap.regional', compact('bulan', 'tahun', 'selectedTahun', 'selectedBulan', 'kategori', 'grouped', 'annualTotals', 'biayaTersedia'));
    }

    public function store(RekapRegionalRequest $request)
    {
        $tahun = $request->integer('tahun');
        $bulan_id = $request->integer('bulan_id');

        RekapBiayaService::regional()->simpan($tahun, $bulan_id, $request->nilai());

        return redirect()->route('rekap.regional.index', ['tahun' => $tahun, 'bulan' => $bulan_id])
            ->with('success', 'Data berhasil disimpan.');
    }

    public function update(RekapRegionalRequest $request, int $tahun, int $bulan_id)
    {
        RekapBiayaService::regional()->ubah($tahun, $bulan_id, $request->nilai());

        return redirect()->route('rekap.regional.index', ['tahun' => $tahun, 'bulan' => $bulan_id])
            ->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(int $tahun, int $bulan_id)
    {
        RekapBiayaService::regional()->hapus($tahun, $bulan_id);

        return redirect()->route('rekap.regional.index', ['tahun' => $tahun])
            ->with('success', 'Semua data untuk bulan ini berhasil dihapus.');
    }

    public function validateRekap(int $tahun, int $bulan_id)
    {
        RekapBiayaService::regional()->validasi($tahun, $bulan_id);

        return redirect()->route('rekap.regional.index', ['tahun' => $tahun, 'bulan' => $bulan_id])
            ->with('success', 'Data berhasil divalidasi.');
    }


    //Controller Biaya Tersedia
    public function storeOrUpdateBiayaTersedia(BiayaTersediaRequest $request)
    {
        $tahun = $request->integer('tahun');
        $nilai = $request->nilai();

        DB::transaction(function () use ($tahun, $nilai) {
            foreach ($nilai as $kategoriId => $nominal) {
                BiayaTersedia::updateOrCreate(['tahun' => $tahun, 'kategori_biaya_id' => $kategoriId], ['total_tersedia' => $nominal]);
            }

            // Baris tanpa kategori menyimpan totalnya
            BiayaTersedia::updateOrCreate(['tahun' => $tahun, 'kategori_biaya_id' => null], ['total_tersedia' => array_sum($nilai)]);
        });

        return redirect()->route('rekap.regional.index', ['tahun' => $tahun])
            ->with('success', 'Data biaya tersedia berhasil diperbarui.');
    }

    /**
     * Menghapus semua data Biaya Tersedia untuk satu tahun.
     */
    public function destroyBiayaTersedia($tahun)
    {
        BiayaTersedia::where('tahun', $tahun)->delete();

        return redirect()->route('rekap.regional.index', ['tahun' => $tahun])
                        ->with('success', 'Data biaya tersedia berhasil dihapus.');
    }
}