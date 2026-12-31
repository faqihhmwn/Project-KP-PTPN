<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\MembacaPeriode;
use App\Http\Requests\Obat\SimpanObatRequest;
use App\Http\Requests\Obat\UbahObatRequest;
use App\Services\KunciPeriode;
use App\Services\StokObatService;
use App\Support\UrlKembali;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Obat;
use App\Models\RekapitulasiValidasiGlobal;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Unit;
use App\Models\RekapitulasiObat;

class AdminObatController extends Controller
{
    use MembacaPeriode;

    public function index(Request $request)
    {
        $unitId = $request->input('unit_id');
        $search = $request->input('search');
        $bulan = now()->month;
        $tahun = now()->year;

        $query = Obat::with(['rekapitulasiObat' => function ($query) {
            $query->orderBy('tanggal', 'desc');
        }]);

        if ($unitId) {
            $query->where('unit_id', $unitId);

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_obat', 'like', "%$search%")
                        ->orWhere('jenis_obat', 'like', "%$search%");
                });
            }

            // $obats = $query->latest()->paginate(10);
            $obats = $query->orderBy('nama_obat')->paginate(50);

        } else {
            // Tidak ada unit dipilih
            // $obats = collect(); // bukan paginator
            $obats = Obat::whereRaw('1 = 0')->paginate(50);
            
        }

        $units = Unit::all();

        return view('admin.obat.index', compact('obats', 'bulan', 'tahun', 'unitId', 'units'));
    }


    public function create()
    {
        return view('admin.obat.create');
    }

    /**
     * Tambahkan obat ke data induk admin (unit NULL) dan ke setiap unit yang belum memilikinya.
     */
    public function store(SimpanObatRequest $request, StokObatService $stok, KunciPeriode $kunci)
    {
        $data = $request->validated();
        $sudahPunya = Obat::whereRaw('UPPER(nama_obat) = ?', [$data['nama_obat']])->pluck('unit_id');
        $unitTujuan = collect([null, ...Unit::orderBy('id')->pluck('id')])->reject(fn ($id) => $sudahPunya->containsStrict($id));

        if ($unitTujuan->filter()->isEmpty()) {
            return back()->withInput()->withErrors(['nama_obat' => 'Obat dengan nama ini sudah ada di semua unit.']);
        }

        DB::transaction(function () use ($data, $unitTujuan, $stok, $kunci) {
            $awalBulan = now()->startOfMonth();
            $barisAwal = [];

            foreach ($unitTujuan as $unitId) {
                $obat = $stok->buatObat($data, $unitId);

                if ($unitId) {
                    $barisAwal[] = ['obat_id' => $obat->id, 'tanggal' => $awalBulan->toDateString(), 'jumlah_keluar' => 0];
                }
            }

            // Export hanya memuat obat yang punya baris rekap, jadi obat baru diberi satu baris kosong
            if (! $kunci->obatTerkunci($awalBulan->month, $awalBulan->year)) {
                $stok->catatPemakaian($barisAwal);
            }
        });

        $dilewati = $sudahPunya->filter()->unique()->count();

        return redirect()->route('admin.obat.index', ['unit_id' => $unitTujuan->last()])
            ->with('success', 'Obat berhasil ditambahkan ke '.$unitTujuan->filter()->count().' unit.'
                .($dilewati ? " $dilewati unit dilewati karena sudah memiliki obat ini." : ''));
    }


    public function show(Request $request, Obat $obat)
    {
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

        $urlKembali = $this->urlKembali($request, $obat);

        return view('admin.obat.show', compact(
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
        $obat->load('unit');
        $urlKembali = $this->urlKembali($request, $obat);

        return view('admin.obat.edit', compact('obat', 'urlKembali'));
    }

    /**
     * Hanya obat yang dipilih yang berubah; obat bernama sama di unit lain tidak disentuh.
     */
    public function update(UbahObatRequest $request, Obat $obat)
    {
        $obat->update($request->validated());

        return redirect()->to($this->urlKembali($request, $obat))
            ->with('success', 'Obat berhasil diperbarui di '.($obat->unit->nama ?? 'data induk').'.');
    }


    /**
     * Hanya obat yang dipilih yang dihapus; obat bernama sama di unit lain tetap ada.
     */
    public function destroy(Obat $obat)
    {
        // Soft delete: riwayat pemakaian dan penerimaan tetap tersimpan
        $obat->delete();

        return redirect()->route('admin.obat.index', ['unit_id' => $obat->unit_id])
            ->with('success', 'Obat berhasil dihapus dari '.($obat->unit->nama ?? 'data induk').'. Riwayatnya tetap tersimpan.');
    }

    private function urlKembali(Request $request, Obat $obat): string
    {
        return UrlKembali::aman($request->input('return_url'), route('admin.obat.index', ['unit_id' => $obat->unit_id]));
    }


    public function rekapitulasi(Request $request)
    {
        [$bulan, $tahun] = $this->periodeDipilih($request);
        $unitId = $request->integer('unit_id') ?: null;

        return view('admin.obat.rekapitulasi', [
            'units' => Unit::all(),
            'unitId' => $unitId,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'daysInMonth' => Carbon::create($tahun, $bulan)->daysInMonth,
            // Kosong sampai admin memilih unit
            'obats' => $unitId ? Obat::with('unit')->where('unit_id', $unitId)->orderBy('nama_obat')->get() : collect(),
            'isValidated' => RekapitulasiValidasiGlobal::where('bulan', $bulan)->where('tahun', $tahun)->exists(),
        ]);
    }



    public function dashboard()
    {
        try {
            $unitId = Auth::guard('admin')->user()->unit_id;

            $totalObat = Obat::where('unit_id', $unitId)->count();

            $transaksiHariIni = RekapitulasiObat::where('unit_id', $unitId)
                ->whereDate('tanggal', Carbon::today())
                ->where('jumlah_keluar', '>', 0)
                ->count();
        } catch (\Exception $e) {
            // Fallback values if database error
            $totalObat = 0;
            $transaksiHariIni = 0;
        }

        return view('admin.obat.dashboard', compact(
            'totalObat',
            'transaksiHariIni'
        ));
    }

    public function showRekapitulasi(Request $request, Obat $obat)
{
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

    return view('admin.obat.detail_rekapitulasi', [
        'obat' => $obat,
        'rekapHarian' => $rekapHarian,
        'bulan' => $bulan,
        'tahun' => $tahun
    ]);
}

}
