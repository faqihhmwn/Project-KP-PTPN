<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RekapitulasiObat extends Model
{
    protected $table = 'rekapitulasi_obats';
    protected $fillable = [
        'obat_id',
        'tanggal',
        'stok_awal',
        'jumlah_keluar',
        'sisa_stok',
        'total_biaya',
        'bulan',
        'tahun',
        'unit_id',
        'user_id',
        'admin_id',
        'harga_satuan',
    ];
    public $timestamps = true;

    // `tanggal` sengaja tidak di-cast: pencarian di controller membandingkannya sebagai teks Y-m-d
    protected $casts = [
        'bulan' => 'integer',
        'tahun' => 'integer',
        'stok_awal' => 'integer',
        'jumlah_keluar' => 'integer',
        'sisa_stok' => 'integer',
        'harga_satuan' => 'decimal:2',
        'total_biaya' => 'decimal:2',
    ];

    /**
     * Termasuk obat yang sudah dihapus, karena riwayatnya masih ditampilkan.
     */
    public function obat()
    {
        return $this->belongsTo(Obat::class, 'obat_id')->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Admin yang terakhir menyimpan; NULL jika disimpan oleh akun unit.
     */
    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Data halaman dan export analisis obat.
     *
     * @param  array{obat?: ?string, jenis?: ?string, start_date?: ?string, end_date?: ?string}  $saring
     * @param  int|null  $unitId  NULL berarti semua unit (khusus admin)
     */
    public function scopeAnalisis(Builder $query, array $saring, ?int $unitId): void
    {
        $query->with(['obat', 'unit'])->orderBy('tanggal');

        if ($unitId !== null) {
            $query->where('unit_id', $unitId);
        }

        foreach (['obat' => 'nama_obat', 'jenis' => 'jenis_obat'] as $isian => $kolom) {
            if (filled($saring[$isian] ?? null)) {
                $query->whereHas('obat', fn ($obat) => $obat->where($kolom, 'like', "%{$saring[$isian]}%"));
            }
        }

        if (filled($saring['start_date'] ?? null) && filled($saring['end_date'] ?? null)) {
            // Batas atas memakai hari berikutnya agar tanggal akhir ikut terhitung penuh
            $query->where('tanggal', '>=', Carbon::parse($saring['start_date'])->toDateString())
                ->where('tanggal', '<', Carbon::parse($saring['end_date'])->addDay()->toDateString());
        }
    }
}
