<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MembacaPeriode;
use App\Http\Requests\Obat\SimpanObatRequest;
use App\Http\Requests\Obat\UbahObatRequest;
use App\Services\StokObatService;
use App\Support\UrlKembali;
use Illuminate\Support\Facades\Gate;
use App\Models\Obat;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\RekapitulasiObat;

class ObatController extends Controller
{
    use MembacaPeriode;

    public function index(Request $request)
    {
        // 1. Secara eksplisit gunakan guard 'web' untuk mendapatkan user
        $user = Auth::guard('web')->user();

        // 2. Lakukan pengecekan jika user tidak ditemukan (pengaman tambahan)
        if (!$user) {
            // Admin punya halaman obat sendiri; selain itu arahkan ke login
            return redirect()->route(Auth::guard('admin')->check() ? 'admin.obat.index' : 'login');
        }

        // 3. Ambil unit_id dari user yang sudah dipastikan ada
        $userUnitId = $this->unitIdPengguna();

        // Load data obat milik unit tersebut
        $query = \App\Models\Obat::with(['rekapitulasiObat' => function ($query) {
            // Urutkan berdasarkan tanggal terbaru
            $query->orderBy('tanggal', 'desc');
        }])->where('unit_id', $userUnitId); // Filter berdasarkan unit user

        // Fitur pencarian
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_obat', 'like', "%{$request->search}%")
                    ->orWhere('jenis_obat', 'like', "%{$request->search}%");
            });
        }

        $obats = $query->orderBy('nama_obat')->get();
        $bulan = now()->month;
        $tahun = now()->year;

        return view('obat.index', compact('obats', 'bulan', 'tahun'));
    }


    public function create()
    {
        return view('obat.create');
    }

    public function store(SimpanObatRequest $request, StokObatService $stok)
    {
        $stok->buatObat($request->validated(), $this->unitIdPengguna());

        return redirect()->route('obat.index')->with('success', 'Obat berhasil ditambahkan.');
    }


    public function show(Request $request, Obat $obat)
    {
        Gate::authorize('view', $obat);

        $obat->load('unit');
        // Load relasi rekapitulasiObat
        $obat->load('rekapitulasiObat');

        $now = Carbon::now();

        // Data bulan ini
        $bulanIni = $obat->rekapitulasiObat()
            ->whereMonth('tanggal', $now->month)
            ->whereYear('tanggal', $now->year)
            ->orderBy('tanggal', 'desc')
            ->get();

        // Data bulan lalu    
        $bulanLalu = $obat->rekapitulasiObat()
            ->whereMonth('tanggal', $now->copy()->subMonth()->month)
            ->whereYear('tanggal', $now->copy()->subMonth()->year)
            ->orderBy('tanggal', 'desc')
            ->get();

        // Ambil tanggal update terakhir bulan ini
        $lastUpdateBulanIni = $obat->rekapitulasiObat()
            ->whereMonth('tanggal', $now->month)
            ->whereYear('tanggal', $now->year)
            ->latest('created_at')
            ->first();

        // Ambil tanggal update terakhir bulan lalu
        $lastUpdateBulanLalu = $obat->rekapitulasiObat()
            ->whereMonth('tanggal', $now->copy()->subMonth()->month)
            ->whereYear('tanggal', $now->copy()->subMonth()->year)
            ->latest('created_at')
            ->first();

        // Hitung total penggunaan bulan ini
        $totalPenggunaanBulanIni = $bulanIni->sum('jumlah_keluar');
        $totalBiayaBulanIni = $bulanIni->sum(fn ($rekap) => $rekap->jumlah_keluar * $obat->hargaPada($rekap));

        // Hitung total penggunaan bulan lalu
        $totalPenggunaanBulanLalu = $bulanLalu->sum('jumlah_keluar');
        $totalBiayaBulanLalu = $bulanLalu->sum(fn ($rekap) => $rekap->jumlah_keluar * $obat->hargaPada($rekap));

        $urlKembali = UrlKembali::aman($request->query('return_url'), route('obat.index'));

        return view('obat.show', compact(
            'obat',
            'urlKembali',
            'bulanIni',
            'bulanLalu',
            'totalPenggunaanBulanIni',
            'totalBiayaBulanIni',
            'totalPenggunaanBulanLalu',
            'totalBiayaBulanLalu',
            'lastUpdateBulanIni',
            'lastUpdateBulanLalu'
        ));


    }

    public function edit(Request $request, Obat $obat)
    {
        Gate::authorize('update', $obat);

        $obat->load('unit');
        $urlKembali = UrlKembali::aman($request->query('return_url'), route('obat.index'));

        return view('obat.edit', compact('obat', 'urlKembali'));
    }

    public function update(UbahObatRequest $request, Obat $obat)
    {
        $obat->update($request->validated());

        return redirect()->to(UrlKembali::aman($request->input('return_url'), route('obat.index')))
            ->with('success', 'Obat berhasil diperbarui.');
    }


    public function destroy(Obat $obat)
    {
        Gate::authorize('delete', $obat);

        // Soft delete: riwayat pemakaian dan penerimaan tetap tersimpan
        $obat->delete();

        return redirect()->route('obat.index')
            ->with('success', 'Obat berhasil dihapus dari daftar. Riwayatnya tetap tersimpan.');
    }

    public function rekapitulasi(Request $request) 
{
    [$bulan, $tahun] = $this->periodeDipilih($request);

    // Ambil data obat
    $obats = Obat::query()
        ->where('unit_id', $this->unitIdPengguna())
        ->orderBy('nama_obat')
        ->get();

    // Cek validasi global (berlaku untuk semua unit)
    $isValidated = \App\Models\RekapitulasiValidasiGlobal::where('bulan', $bulan)
        ->where('tahun', $tahun)
        ->exists();

    $daysInMonth = Carbon::createFromDate($tahun, (int)$bulan, 1)->daysInMonth;

    return view('obat.rekapitulasi', compact(
        'obats',
        'bulan',
        'tahun',
        'daysInMonth',
        'isValidated'
    ));
}


    public function dashboard()
    {
        $unitId = $this->unitIdPengguna();
        $totalObat = Obat::where('unit_id', $unitId)->count();
        $transaksiHariIni = RekapitulasiObat::where('unit_id', $unitId)
            ->whereDate('tanggal', Carbon::today())
            ->where('jumlah_keluar', '>', 0)
            ->count();

        return view('obat.dashboard', compact(
            'totalObat',
            'transaksiHariIni'
        ));
    }

    public function showRekapitulasi(Request $request, Obat $obat)
{
    Gate::authorize('view', $obat);

    // Pastikan relasi unit dimuat
    $obat->load('unit');

    // Get bulan & tahun dari request atau default ke bulan/tahun sekarang
    [$bulan, $tahun] = $this->periodeDipilih($request);

    // Ambil rekap harian untuk bulan & tahun yang dipilih
    $rekapHarian = \App\Models\RekapitulasiObat::where('obat_id', $obat->id)
        ->where('bulan', $bulan)
        ->where('tahun', $tahun)
        ->where('jumlah_keluar', '>', 0) // Hanya tampilkan hari yang ada transaksi
        ->orderBy('tanggal', 'asc')
        ->get();

    return view('obat.detail_rekapitulasi', [
        'obat' => $obat,
        'rekapHarian' => $rekapHarian,
        'bulan' => $bulan,
        'tahun' => $tahun
    ]);
}
}
