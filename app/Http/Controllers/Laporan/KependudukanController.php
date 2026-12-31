<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\MenyimpanLaporanBulanan;
use App\Services\LaporanBulananService;
use Illuminate\Support\Facades\Gate;
use App\Models\LaporanBulanan;
use App\Models\SubKategori;
use App\Models\Unit;
use App\Models\LaporanApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Exports\LaporanKependudukanExport;
use Maatwebsite\Excel\Facades\Excel;

class KependudukanController extends Controller
{
    use MenyimpanLaporanBulanan;

    const KATEGORI_ID = 1;

    public function index(Request $request)
    {
        $is_admin = Auth::guard('admin')->check();
        $authUser = Auth::guard('admin')->user() ?? Auth::guard('web')->user();

        $subkategori = SubKategori::where('kategori_id', self::KATEGORI_ID)->get();
        // Halaman unit tidak menerima data unit lain, termasuk di JavaScript-nya
        $units = $is_admin ? Unit::all() : collect();

        $existingData = $this->batasiKeUnit(LaporanBulanan::where('kategori_id', self::KATEGORI_ID))
            ->select('unit_id', 'bulan', 'tahun')
            ->distinct()
            ->get()
            ->keyBy(function ($item) {
                return $item->unit_id . '-' . $item->bulan . '-' . $item->tahun;
            });

        $query = LaporanBulanan::with(['subkategori', 'unit'])
            ->where('kategori_id', self::KATEGORI_ID);

        // Filter
        $unitId = $request->input('unit_id');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $subkategoriId = $request->input('subkategori_id');

        if ($is_admin) {
            if ($unitId) $query->where('unit_id', $unitId);
        } else {
            // User biasa selalu difilter berdasarkan unitnya
            $query->where('unit_id', $this->unitIdPengguna());
        }

        if ($subkategoriId) $query->where('subkategori_id', $subkategoriId);
        if ($bulan) $query->where('bulan', $bulan);
        if ($tahun) $query->where('tahun', $tahun);

        $data = $query->orderBy('tahun', 'desc')
            ->orderByRaw("CAST(bulan AS UNSIGNED) DESC")
            ->orderBy('subkategori_id', 'asc')
            ->paginate(10)
            ->appends($request->query());

        $approvals = $this->batasiKeUnit(LaporanApproval::where('kategori_id', self::KATEGORI_ID))->get()->keyBy(function ($item) {
            return $item->unit_id . '-' . $item->bulan . '-' . $item->tahun;
        });

        $viewData = compact('data', 'subkategori', 'units', 'unitId', 'bulan', 'tahun', 'approvals', 'subkategoriId', 'authUser', 'existingData');

        if ($request->ajax()) {
            if ($is_admin) {
                return view('admin.laporan.partials.kependudukan_admin_content', $viewData)->render();
            } else {
                return view('laporan.partials.kependudukan_table', $viewData)->render();
            }
        }

        if ($is_admin) {
            return view('admin.laporan.kependudukan', $viewData);
        } else {
            return view('laporan.kependudukan', $viewData);
        }
    }

    public function destroy(LaporanBulananService $layanan, $id)
    {
        $laporan = LaporanBulanan::where('kategori_id', self::KATEGORI_ID)->findOrFail($id);
        Gate::authorize('delete', $laporan);
        $layanan->hapus($laporan);

        return back()->with('success', 'Data berhasil dihapus.');
    }

    public function checkData(Request $request)
    {
        $is_admin = Auth::guard('admin')->check();
        $authUser = Auth::guard('admin')->user() ?? Auth::guard('web')->user();

        $unitId = $is_admin ? $request->query('unit_id') : $authUser->unit_id;

        if (!$unitId || !$request->query('bulan') || !$request->query('tahun')) {
            return response()->json(['exists' => false]);
        }

        $existingData = LaporanBulanan::where('unit_id', $unitId)
            ->where('kategori_id', self::KATEGORI_ID)
            ->where('bulan', $request->query('bulan'))
            ->where('tahun', $request->query('tahun'))
            ->exists();

        return response()->json(['exists' => $existingData]);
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

        $fileName = 'laporan_kependudukan_' . date('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new LaporanKependudukanExport($unitId, $bulan, $tahun, $subkategoriId), $fileName);
    }
}
