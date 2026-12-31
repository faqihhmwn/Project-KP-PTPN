<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MembacaPeriode;
use App\Http\Requests\Obat\SimpanObatRequest;
use App\Http\Requests\Obat\UbahObatRequest;
use App\Models\Obat;
use App\Services\KunciPeriode;
use App\Services\StokObatService;
use App\Support\UrlKembali;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman obat untuk akun unit. Admin memakai AdminObatController, kecuali rincian per obat.
 */
class ObatController extends Controller
{
    use MembacaPeriode;

    public function index(Request $request)
    {
        if ($this->adalahAdmin()) {
            return redirect()->route('admin.obat.index');
        }

        $obats = Obat::with('unit')
            ->where('unit_id', $this->unitIdPengguna())
            ->when($request->input('search'), fn ($query, $kata) => $query->search($kata))
            ->orderBy('nama_obat')
            ->get();

        return view('obat.index', [
            'obats' => $obats,
            'stokSisa' => Obat::stokSisaUntuk($obats, now()->month, now()->year),
        ]);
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

    public function show(Request $request, Obat $obat, StokObatService $stok)
    {
        Gate::authorize('view', $obat);

        return view('obat.show', [
            'obat' => $obat->load('unit'),
            'urlKembali' => UrlKembali::aman($request->query('return_url'), route('obat.index')),
            'bulanIni' => $stok->ringkasanPemakaian($obat, now()),
            'bulanLalu' => $stok->ringkasanPemakaian($obat, now()->subMonthNoOverflow()),
        ]);
    }

    public function edit(Request $request, Obat $obat)
    {
        Gate::authorize('update', $obat);

        return view('obat.edit', [
            'obat' => $obat->load('unit'),
            'urlKembali' => UrlKembali::aman($request->query('return_url'), route('obat.index')),
        ]);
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

    public function rekapitulasi(Request $request, StokObatService $stok, KunciPeriode $kunci)
    {
        [$bulan, $tahun] = $this->periodeDipilih($request);
        $obats = Obat::with('unit')->where('unit_id', $this->unitIdPengguna())->orderBy('nama_obat')->get();

        return view('obat.rekapitulasi', [
            'obats' => $obats,
            'rekap' => $stok->rekapSebulan($obats, $bulan, $tahun),
            'bulan' => $bulan,
            'tahun' => $tahun,
            'daysInMonth' => Carbon::create($tahun, $bulan)->daysInMonth,
            'isValidated' => $kunci->obatTerkunci($bulan, $tahun),
        ]);
    }

    public function dashboard()
    {
        return view('obat.dashboard', ['totalObat' => Obat::where('unit_id', $this->unitIdPengguna())->count()]);
    }

    /**
     * Rincian harian satu obat; dipakai juga oleh route admin.
     */
    public function showRekapitulasi(Request $request, Obat $obat, StokObatService $stok)
    {
        Gate::authorize('view', $obat);

        [$bulan, $tahun] = $this->periodeDipilih($request);

        return view('obat.detail_rekapitulasi', [
            'obat' => $obat->load('unit'),
            'rekapHarian' => $stok->pemakaianSebulan($obat, $bulan, $tahun),
            'bulan' => $bulan,
            'tahun' => $tahun,
        ]);
    }
}
