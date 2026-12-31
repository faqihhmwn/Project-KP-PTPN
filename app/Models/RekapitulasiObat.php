<?php

namespace App\Models;

use App\Models\User;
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
}