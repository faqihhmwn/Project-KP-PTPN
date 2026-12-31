<?php

namespace App\Http\Controllers\Laporan;

use App\Enums\JenisLaporan;
use App\Exports\LaporanBulananExport;
use App\Http\Controllers\Concerns\MenyetujuiLaporan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Laporan\SimpanLaporanBulananRequest;
use App\Http\Requests\Laporan\UbahLaporanBulananRequest;
use App\Models\LaporanApproval;
use App\Models\LaporanBulanan;
use App\Models\SubKategori;
use App\Models\Unit;
use App\Services\LaporanBulananService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Perilaku yang sama untuk ke-15 laporan standar: isi, ubah, setujui, dan export.
 *
 * Kelas turunan cukup menentukan jenisnya, dan menimpa method hanya bila laporannya berbeda.
 *
 * @property-read JenisLaporan JENIS Konstanta kelas yang wajib didefinisikan kelas turunan
 */
abstract class LaporanBulananController extends Controller
{
    use MenyetujuiLaporan;

    public function index(Request $request)
    {
        $adalahAdmin = $this->adalahAdmin();
        [$unitId, $bulan, $tahun, $subkategoriId] = $this->filter($request);

        $data = $this->batasiKeUnit($this->laporan())
            ->with(['subkategori', 'unit'])
            ->when($adalahAdmin && $unitId, fn ($query) => $query->where('unit_id', $unitId))
            ->when($subkategoriId, fn ($query) => $query->where('subkategori_id', $subkategoriId))
            ->when($bulan, fn ($query) => $query->where('bulan', $bulan))
            ->when($tahun, fn ($query) => $query->where('tahun', $tahun))
            ->orderByDesc('tahun')
            ->orderByRaw('CAST(bulan AS UNSIGNED) DESC') // kolom bulan bertipe teks
            ->orderBy('subkategori_id')
            ->paginate(10)
            ->withQueryString();

        $isiHalaman = [
            'jenis' => static::JENIS,
            'adalahAdmin' => $adalahAdmin,
            'data' => $data,
            'approvals' => $this->batasiKeUnit(LaporanApproval::where('kategori_id', static::JENIS))->get()->keyBy($this->kunciPeriode(...)),
            'subkategori' => SubKategori::where('kategori_id', static::JENIS)->get(),
            // Halaman unit tidak menerima data unit lain, termasuk di JavaScript-nya
            'units' => $adalahAdmin ? Unit::all() : collect(),
            'unitId' => $unitId,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'subkategoriId' => $subkategoriId,
        ];

        // Filter dan pindah halaman hanya memuat ulang tabelnya
        if ($request->ajax()) {
            return view('laporan.standar.tabel', $isiHalaman);
        }

        if ($adalahAdmin) {
            return view('admin.laporan.standar.index', $isiHalaman);
        }

        return view('laporan.standar.index', $isiHalaman + [
            'unit' => Auth::guard('web')->user()->unit,
            'periodeTerisi' => $this->batasiKeUnit($this->laporan())
                ->select('unit_id', 'bulan', 'tahun')->distinct()->get()->keyBy($this->kunciPeriode(...)),
        ]);
    }

    public function store(SimpanLaporanBulananRequest $request, LaporanBulananService $layanan)
    {
        $layanan->simpan(
            static::JENIS->value,
            $request->unitId(),
            $request->integer('bulan'),
            $request->integer('tahun'),
            $request->validated('jumlah'),
            Auth::guard('web')->id()
        );

        return back()->with('success', 'Laporan berhasil disimpan.');
    }

    public function update(UbahLaporanBulananRequest $request, LaporanBulananService $layanan)
    {
        $layanan->ubah($request->laporan(), $request->integer('jumlah'));

        return back()->with('success', 'Laporan berhasil diperbarui.');
    }

    public function export(Request $request)
    {
        [$unitId, $bulan, $tahun, $subkategoriId] = $this->filter($request);

        if (! $this->adalahAdmin()) {
            $unitId = $this->unitIdPengguna();
        }

        return Excel::download(
            new LaporanBulananExport(static::JENIS, $unitId, $bulan, $tahun, $subkategoriId),
            "laporan_{$this->namaBerkas()}_".date('Y-m-d_H-i-s').'.xlsx'
        );
    }

    protected function namaBerkas(): string
    {
        return str_replace('-', '_', static::JENIS->slug());
    }

    protected function laporan()
    {
        return LaporanBulanan::where('kategori_id', static::JENIS);
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?string, 3: ?string}
     */
    private function filter(Request $request): array
    {
        return [$request->input('unit_id'), $request->input('bulan'), $request->input('tahun'), $request->input('subkategori_id')];
    }

    /**
     * Kunci pencarian persetujuan; dipakai juga oleh tabel dan JavaScript form unit.
     */
    private function kunciPeriode(LaporanApproval|LaporanBulanan $baris): string
    {
        return "{$baris->unit_id}-{$baris->bulan}-{$baris->tahun}";
    }
}
