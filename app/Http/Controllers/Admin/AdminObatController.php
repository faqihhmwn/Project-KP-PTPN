<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\MembacaPeriode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Obat\SimpanObatRequest;
use App\Http\Requests\Obat\UbahObatRequest;
use App\Models\Obat;
use App\Models\Unit;
use App\Services\KunciPeriode;
use App\Services\StokObatService;
use App\Support\UrlKembali;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminObatController extends Controller
{
    use MembacaPeriode;

    public function index(Request $request)
    {
        $unitId = $request->integer('unit_id') ?: null;

        $obats = Obat::with('unit')
            ->when($unitId, fn ($query) => $query->where('unit_id', $unitId), fn ($query) => $query->whereRaw('1 = 0')) // kosong sampai unit dipilih
            ->when($request->input('search'), fn ($query, $kata) => $query->search($kata))
            ->orderBy('nama_obat')
            ->paginate(50);

        return view('admin.obat.index', [
            'obats' => $obats,
            'stokSisa' => Obat::stokSisaUntuk($obats->getCollection(), now()->month, now()->year),
            'unitId' => $unitId,
            'units' => Unit::all(),
        ]);
    }

    public function create()
    {
        return view('obat.create');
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

    public function show(Request $request, Obat $obat, StokObatService $stok)
    {
        return view('obat.show', [
            'obat' => $obat->load('unit'),
            'urlKembali' => $this->urlKembali($request, $obat),
            'bulanIni' => $stok->ringkasanPemakaian($obat, now()),
            'bulanLalu' => $stok->ringkasanPemakaian($obat, now()->subMonthNoOverflow()),
        ]);
    }

    public function edit(Request $request, Obat $obat)
    {
        return view('admin.obat.edit', ['obat' => $obat->load('unit'), 'urlKembali' => $this->urlKembali($request, $obat)]);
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

    public function rekapitulasi(Request $request, StokObatService $stok, KunciPeriode $kunci)
    {
        [$bulan, $tahun] = $this->periodeDipilih($request);
        $unitId = $request->integer('unit_id') ?: null;

        // Kosong sampai admin memilih unit
        $obats = $unitId ? Obat::with('unit')->where('unit_id', $unitId)->orderBy('nama_obat')->get() : collect();

        return view('admin.obat.rekapitulasi', [
            'units' => Unit::all(),
            'unitId' => $unitId,
            'obats' => $obats,
            'rekap' => $stok->rekapSebulan($obats, $bulan, $tahun),
            'bulan' => $bulan,
            'tahun' => $tahun,
            'daysInMonth' => Carbon::create($tahun, $bulan)->daysInMonth,
            'isValidated' => $kunci->obatTerkunci($bulan, $tahun),
        ]);
    }

    /**
     * Jumlahnya dihitung dari data induk (obat tanpa unit), bukan gabungan semua unit.
     */
    public function dashboard()
    {
        return view('obat.dashboard', ['totalObat' => Obat::whereNull('unit_id')->count()]);
    }
}
