<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catatan perubahan stok; ditulis oleh StokObatService dan tidak pernah diubah.
 */
class RiwayatStokObat extends Model
{
    public const STOK_AWAL = 'stok_awal';

    public const PENERIMAAN = 'penerimaan';

    public const PEMAKAIAN = 'pemakaian';

    public const UPDATED_AT = null;

    protected $table = 'riwayat_stok_obats';

    protected $fillable = [
        'obat_id',
        'unit_id',
        'user_id',
        'admin_id',
        'jenis',
        'tanggal',
        'jumlah_sebelum',
        'jumlah_sesudah',
        'stok_sebelum',
        'stok_sesudah',
    ];

    public function obat()
    {
        return $this->belongsTo(Obat::class)->withTrashed();
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
