<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use Illuminate\Support\Collection;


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

    /**
     * Stok pembuka bulan tersebut: sisa stok akhir bulan sebelumnya yang terbawa otomatis.
     */
    public function stokAwal(?int $bulan = null, ?int $tahun = null): int
    {
        return self::stokAwalUntuk(collect([$this]), $bulan ?? now()->month, $tahun ?? now()->year)[$this->id];
    }

    /**
     * Stok penutup bulan tersebut, yang sama dengan stok pembuka bulan berikutnya.
     */
    public function stokSisa(?int $bulan = null, ?int $tahun = null): int
    {
        return self::stokSisaUntuk(collect([$this]), $bulan ?? now()->month, $tahun ?? now()->year)[$this->id];
    }

    /**
     * Stok awal banyak obat sekaligus, dengan dua query berapa pun jumlah obatnya.
     *
     * Rumusnya: stok saat obat didaftarkan + semua penerimaan - semua pemakaian sebelum bulan itu.
     *
     * @param  Collection<int, Obat>  $obats
     * @return Collection<int, int> ID obat => stok
     */
    public static function stokAwalUntuk(Collection $obats, int $bulan, int $tahun): Collection
    {
        $awalBulan = sprintf('%04d-%02d-01', $tahun, $bulan);
        $kunci = fn ($obatId, $unitId) => "$obatId|$unitId";

        // Hanya transaksi di unit pemilik obat yang dihitung
        $jumlah = fn (string $model, string $kolomTanggal, string $kolomJumlah) => $model::whereIn('obat_id', $obats->pluck('id'))
            ->where($kolomTanggal, '<', $awalBulan)
            ->groupBy('obat_id', 'unit_id')
            ->selectRaw("obat_id, unit_id, sum($kolomJumlah) as total")
            ->get()
            ->mapWithKeys(fn ($baris) => [$kunci($baris->obat_id, $baris->unit_id) => (int) $baris->total]);

        $masuk = $jumlah(PenerimaanObat::class, 'tanggal_masuk', 'jumlah_masuk');
        $keluar = $jumlah(RekapitulasiObat::class, 'tanggal', 'jumlah_keluar');

        return $obats->toBase()->mapWithKeys(function (Obat $obat) use ($masuk, $keluar, $kunci) {
            $k = $kunci($obat->id, $obat->unit_id);

            return [$obat->id => (int) $obat->stok_awal + $masuk->get($k, 0) - $keluar->get($k, 0)];
        });
    }

    /**
     * @param  Collection<int, Obat>  $obats
     * @return Collection<int, int> ID obat => stok
     */
    public static function stokSisaUntuk(Collection $obats, int $bulan, int $tahun): Collection
    {
        return $bulan === 12
            ? self::stokAwalUntuk($obats, 1, $tahun + 1)
            : self::stokAwalUntuk($obats, $bulan + 1, $tahun);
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
