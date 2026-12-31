<?php

namespace App\Http\Controllers\Rekap;

use App\Http\Requests\Rekap\RekapBpjsRequest;
use App\Services\RekapBiayaService;
use App\Http\Controllers\Controller;
use App\Models\Bulan;
use App\Models\KategoriIuran;
use App\Models\RekapBpjsIuran;
use Illuminate\Http\Request;

class BpjsController extends Controller
{
    public function index(Request $request)
    {
        $tahun = range(date('Y'), 2000);
        $selectedTahun = $request->tahun ?? null;
        $selectedBulan = $request->bulan ?? null;

        $bulan = Bulan::orderBy('id')->get();
        $kategori = KategoriIuran::orderBy('id')->get();

        $grouped = [];
        $annualTotals = [];

        // Inisialisasi annualTotals untuk semua kategori dan total keseluruhan
        foreach ($kategori as $k) {
            $annualTotals[$k->id] = 0;
        }
        $annualTotals['all_kategoris_total'] = 0;

        if ($selectedTahun) {
            $rawData = RekapBpjsIuran::with(['kategoriIuran', 'bulan'])
                ->where('tahun', $selectedTahun)
                ->get();

            foreach ($rawData as $row) {
                $bulanId = $row->bulan_id;
                $kategoriId = $row->kategori_iuran_id;

                if (!isset($grouped[$bulanId])) {
                    $grouped[$bulanId] = [
                        'id' => $row->id,
                        'bulan_id' => $bulanId,
                        'bulan' => $row->bulan->nama,
                        'tahun' => $row->tahun,
                        'validasi' => false,
                        'kategori' => [],
                        'total_iuran_bpjs' => 0
                    ];
                }

                if ($kategoriId === null) {
                    // Status validasi hanya disimpan di baris total
                    $grouped[$bulanId]['validasi'] = $row->validasi;
                    $grouped[$bulanId]['total_iuran_bpjs'] = $row->total_iuran_bpjs;
                    $annualTotals['all_kategoris_total'] += $row->total_iuran_bpjs;
                } else {
                    $grouped[$bulanId]['kategori'][$kategoriId] = $row->total_iuran_bpjs;
                    $annualTotals[$kategoriId] += $row->total_iuran_bpjs;
                }

            // Penting: Setelah loop selesai, urutkan $grouped berdasarkan bulan_id
            }
            ksort($grouped);
    }
    return view('rekap.bpjs', compact('bulan', 'tahun', 'selectedTahun', 'selectedBulan', 'kategori', 'grouped', 'annualTotals'));

}

    public function store(RekapBpjsRequest $request)
    {
        $tahun = $request->integer('tahun');
        $bulan_id = $request->integer('bulan_id');

        RekapBiayaService::bpjs()->simpan($tahun, $bulan_id, $request->nilai());

        return redirect()->route('rekap.bpjs.index', ['tahun' => $tahun, 'bulan' => $bulan_id])
            ->with('success', 'Data berhasil disimpan.');
    }

    public function update(RekapBpjsRequest $request, int $tahun, int $bulan_id)
    {
        RekapBiayaService::bpjs()->ubah($tahun, $bulan_id, $request->nilai());

        return redirect()->route('rekap.bpjs.index', ['tahun' => $tahun, 'bulan' => $bulan_id])
            ->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(int $tahun, int $bulan_id)
    {
        RekapBiayaService::bpjs()->hapus($tahun, $bulan_id);

        return redirect()->route('rekap.bpjs.index', ['tahun' => $tahun])
            ->with('success', 'Semua data untuk bulan ini berhasil dihapus.');
    }

    public function validateRekap(int $tahun, int $bulan_id)
    {
        RekapBiayaService::bpjs()->validasi($tahun, $bulan_id);

        return redirect()->route('rekap.bpjs.index', ['tahun' => $tahun, 'bulan' => $bulan_id])
            ->with('success', 'Data berhasil divalidasi.');
    }
}