<?php

namespace App\Http\Controllers\Laporan;

use App\Enums\JenisLaporan;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\MenyetujuiLaporan;
use App\Services\LaporanBulananService;
use Illuminate\Support\Facades\Gate;
use App\Http\Requests\Laporan\KategoriKhususRequest;
use App\Models\InputManual;
use App\Models\SubKategori;
use App\Models\Unit;
use App\Models\LaporanApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Exports\LaporanKategoriKhususExport;
use Maatwebsite\Excel\Facades\Excel;

class KategoriKhususController extends Controller
{
    use MenyetujuiLaporan;

    const JENIS = JenisLaporan::KategoriKhusus;

    public function index(Request $request)
    {
        $is_admin = Auth::guard('admin')->check();
        $authUser = Auth::guard('admin')->user() ?? Auth::guard('web')->user();

        $subkategoris = SubKategori::where('kategori_id', self::JENIS)->get();
        // Halaman unit tidak menerima data unit lain, termasuk di JavaScript-nya
        $units = $is_admin ? Unit::all() : collect();

        $query = InputManual::with(['subkategori', 'unit'])
            ->whereHas('subkategori', function ($q) {
                $q->where('kategori_id', self::JENIS);
            });

        // Filter
        $unitId = $request->input('unit_id');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $subkategoriId = $request->input('subkategori_id');
        $status = $request->input('status');
        $searchName = $request->input('search_name');
        $jenisDisabilitas = $request->input('jenis_disabilitas');

        if ($is_admin) {
            if ($unitId) $query->where('unit_id', $unitId);
        } else {
            $query->where('unit_id', $this->unitIdPengguna());
        }

        if ($subkategoriId) $query->where('subkategori_id', $subkategoriId);
        if ($status) $query->where('status', $status);
        if ($searchName) $query->where('nama', 'like', '%' . $searchName . '%');
        if ($jenisDisabilitas) $query->where('jenis_disabilitas', $jenisDisabilitas);
        if ($bulan) $query->where('bulan', $bulan);
        if ($tahun) $query->where('tahun', $tahun);
        
        $data = $query->orderBy('created_at', 'desc')
                      ->paginate(10)
                      ->appends($request->query());

        $approvals = $this->batasiKeUnit(LaporanApproval::where('kategori_id', self::JENIS))->get()->keyBy(function ($item) {
            return $item->unit_id . '-' . $item->bulan . '-' . $item->tahun;
        });

        $viewData = compact('data', 'subkategoris', 'units', 'unitId', 'bulan', 'tahun', 'subkategoriId', 'status', 'searchName', 'authUser', 'jenisDisabilitas', 'approvals');

        if ($request->ajax()) {
            if ($is_admin) {
                return view('admin.laporan.partials.kategori-khusus_admin_content', $viewData)->render();
            } else {
                return view('laporan.partials.kategori-khusus_table', $viewData)->render();
            }
        }
        
        if ($is_admin) {
            return view('admin.laporan.kategori-khusus', $viewData);
        } else {
            return view('laporan.kategori-khusus', $viewData);
        }
    }

    public function store(KategoriKhususRequest $request, LaporanBulananService $layanan)
    {
        $data = new InputManual(['user_id' => Auth::guard('web')->id()]);
        $layanan->simpanKategoriKhusus($data, self::JENIS->value, $request->isian());

        return back()->with('success', 'Data berhasil ditambahkan.');
    }

    public function update(KategoriKhususRequest $request, LaporanBulananService $layanan)
    {
        $layanan->simpanKategoriKhusus($request->dataKhusus(), self::JENIS->value, $request->isian());

        return back()->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(LaporanBulananService $layanan, $id)
    {
        $data = InputManual::findOrFail($id);
        Gate::authorize('delete', $data);
        $layanan->hapusKategoriKhusus($data, self::JENIS->value);

        return back()->with('success', 'Data berhasil dihapus.');
    }

    public function export(Request $request)
    {       
        $unitId = $request->input('unit_id');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $subkategoriId = $request->input('subkategori_id');

        if (Auth::guard('web')->check()) {
            $unitId = $this->unitIdPengguna();
        }

        $fileName = 'laporan_kategori_khusus_' . date('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new LaporanKategoriKhususExport($unitId, $bulan, $tahun, $subkategoriId), $fileName);
    }
}