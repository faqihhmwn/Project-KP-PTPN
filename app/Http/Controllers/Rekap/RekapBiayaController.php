<?php

namespace App\Http\Controllers\Rekap;

use App\Exports\RekapTahunanExport;
use App\Http\Controllers\Controller;
use App\Models\Bulan;
use App\Services\RekapBiayaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Bagian yang sama dari rekap Regional, BPJS, dan Kapitasi. Route-nya dijaga middleware `admin`.
 */
abstract class RekapBiayaController extends Controller
{
    abstract protected function rekap(): RekapBiayaService;

    /** Bagian nama route setelah `rekap.`, sekaligus nama view-nya. */
    abstract protected function nama(): string;

    /**
     * @return array{0: RekapTahunanExport, 1: string} export dan awal nama berkasnya
     */
    abstract protected function berkasExport(int $tahun): array;

    public function index(Request $request)
    {
        $tahun = $request->integer('tahun') ?: null;

        return view("rekap.{$this->nama()}", [
            'bulan' => Bulan::orderBy('id')->get(),
            'tahun' => range(date('Y'), 2000),
            'selectedTahun' => $tahun,
            'selectedBulan' => $request->input('bulan'),
            'kategori' => $this->rekap()->kategori(),
            ...$this->rekap()->ringkasan($tahun),
            ...$this->dataTambahan($tahun),
        ]);
    }

    public function destroy(int $tahun, int $bulan_id)
    {
        $this->rekap()->hapus($tahun, $bulan_id);

        return $this->kembali('Semua data untuk bulan ini berhasil dihapus.', $tahun);
    }

    public function validateRekap(int $tahun, int $bulan_id)
    {
        $this->rekap()->validasi($tahun, $bulan_id);

        return $this->kembali('Data berhasil divalidasi.', $tahun, $bulan_id);
    }

    public function export(Request $request)
    {
        $tahun = (int) $request->validate(['tahun' => ['required', 'integer']])['tahun'];
        [$export, $awalan] = $this->berkasExport($tahun);

        return Excel::download($export, "{$awalan}_{$tahun}.xlsx");
    }

    /**
     * Data khusus halaman ini di luar tabel rekap.
     */
    protected function dataTambahan(?int $tahun): array
    {
        return [];
    }

    protected function kembali(string $pesan, int $tahun, ?int $bulanId = null): RedirectResponse
    {
        return redirect()
            ->route("rekap.{$this->nama()}.index", array_filter(['tahun' => $tahun, 'bulan' => $bulanId]))
            ->with('success', $pesan);
    }
}
