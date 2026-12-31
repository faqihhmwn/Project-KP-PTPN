<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\MenyimpanLaporanBulanan;
use App\Models\LaporanBulanan;
use App\Models\SubKategori;
use App\Models\Unit;
use App\Models\LaporanApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Exports\LaporanOpnameExport;
use Maatwebsite\Excel\Facades\Excel;

class OpnameController extends Controller
{
    use MenyimpanLaporanBulanan;

    const KATEGORI_ID = 3; // ID untuk kategori Opname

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
                return view('admin.laporan.partials.opname_admin_content', $viewData)->render();
            } else {
                return view('laporan.partials.opname_table', $viewData)->render();
            }
        }

        if ($is_admin) {
            return view('admin.laporan.opname', $viewData);
        } else {
            return view('laporan.opname', $viewData);
        }
    }

    public function export(Request $request)
    {
        $unitId = $request->input('unit_id');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $subkategoriId = $request->input('subkategori_id');

        // Jika yang login adalah user biasa (bukan admin),
        // paksa filter unit_id menjadi unit milik user tersebut.
        if (Auth::guard('web')->check()) {
            $unitId = $this->unitIdPengguna();
        }

        $fileName = 'laporan_opname_' . date('Y-m-d_H-i-s') . '.xlsx';

        // Panggil class export yang baru dengan parameter filter
        return Excel::download(new LaporanOpnameExport($unitId, $bulan, $tahun, $subkategoriId), $fileName);
    }
}