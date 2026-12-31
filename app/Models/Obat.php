<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;


class Obat extends Model
{
    // Obat yang dihapus hanya disembunyikan agar riwayat pemakaiannya tetap utuh
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nama_obat',
        'jenis_obat',
        'harga_satuan',
        'satuan',
        'stok_awal',
        'stok_sisa',
        'keterangan',
        'unit_id',
        'expired_date',
    ];

    protected $casts = [
        'harga_satuan' => 'decimal:2',
        'expired_date' => 'date',
    ];

    // Scope untuk search
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('nama_obat', 'like', "%{$search}%")
                ->orWhere('jenis_obat', 'like', "%{$search}%");
        });
    }

    // Relationship dengan rekapitulasi obat
    public function rekapitulasiObat()
    {
        return $this->hasMany(\App\Models\RekapitulasiObat::class);
    }

    // Method untuk mendapatkan stok awal berdasarkan bulan dan tahun
    public function stokAwal($bulan = null, $tahun = null)
    {
        $bulan = $bulan ?? now()->month;
        $tahun = $tahun ?? now()->year;

        $bulanSebelumnya = $bulan == 1 ? 12 : $bulan - 1;
        $tahunSebelumnya = $bulan == 1 ? $tahun - 1 : $tahun;

        // Ambil tanggal akhir bulan sebelumnya
        $tanggalAkhirBulanLalu = \Carbon\Carbon::createFromDate($tahunSebelumnya, $bulanSebelumnya, 1)->endOfMonth()->format('Y-m-d');

        // Ambil semua penerimaan sampai akhir bulan lalu
        $jumlahMasuk = \App\Models\PenerimaanObat::where('obat_id', $this->id)
            ->where('unit_id', $this->unit_id)
            ->whereDate('tanggal_masuk', '<=', $tanggalAkhirBulanLalu)
            ->sum('jumlah_masuk');

        // Ambil semua pengeluaran sampai akhir bulan lalu
        $jumlahKeluar = \App\Models\RekapitulasiObat::where('obat_id', $this->id)
            ->where('unit_id', $this->unit_id)
            ->whereDate('tanggal', '<=', $tanggalAkhirBulanLalu)
            ->sum('jumlah_keluar');

        return $this->stok_awal + $jumlahMasuk - $jumlahKeluar;
    }

    // Method untuk mendapatkan sisa stok berdasarkan rekapitulasi terbaru
    public function stokSisa($bulan = null, $tahun = null)
    {
        $bulan = $bulan ?? now()->month;
        $tahun = $tahun ?? now()->year;

        // Ambil stok awal
        $stokAwal = $this->stokAwal($bulan, $tahun);

        // Jumlah masuk (dari penerimaan)
        $jumlahMasuk = \App\Models\PenerimaanObat::where('obat_id', $this->id)
            ->where('unit_id', $this->unit_id)
            ->whereMonth('tanggal_masuk', $bulan)
            ->whereYear('tanggal_masuk', $tahun)
            ->sum('jumlah_masuk');

        // Jumlah keluar (dari rekapitulasi)
        $jumlahKeluar = \App\Models\RekapitulasiObat::where('obat_id', $this->id)
            ->where('unit_id', $this->unit_id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->sum('jumlah_keluar');

        return $stokAwal + $jumlahMasuk - $jumlahKeluar;
    }

    // Method untuk check apakah obat akan expired
    public function isExpiringSoon($days = 30)
    {
        if (!$this->expired_date) {
            return false;
        }

        return $this->expired_date->diffInDays(Carbon::now()) <= $days;
    }

    /**
     * Harga yang berlaku untuk satu baris pemakaian.
     *
     * Pemakaian yang sudah tercatat memakai harga saat itu (snapshot), sehingga perubahan
     * harga obat tidak mengubah biaya bulan-bulan yang lalu.
     */
    public function hargaPada(?RekapitulasiObat $rekap): float
    {
        $hargaTercatat = $rekap?->jumlah_keluar > 0 ? $rekap->harga_satuan : null;

        return (float) ($hargaTercatat ?? $this->harga_satuan);
    }

    // Method untuk format harga
    public function getFormattedHargaAttribute()
    {
        return 'Rp ' . number_format($this->harga_satuan, 0, ',', '.');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
