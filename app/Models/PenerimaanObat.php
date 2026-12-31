<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenerimaanObat extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang terhubung dengan model ini.
     *
     * @var string
     */
    protected $table = 'penerimaan_obats';

    /**
     * Kolom yang dapat diisi secara massal (mass assignable).
     *
     * @var array
     */
    protected $fillable = [
    'obat_id',
    'unit_id',
    'jumlah_masuk',
    'tanggal_masuk',
    'catatan',
    'user_id',
    'admin_id',
];


    /**
     * Termasuk obat yang sudah dihapus, karena riwayatnya masih ditampilkan.
     */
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

    /**
     * Admin yang terakhir menyimpan; NULL jika disimpan oleh akun unit.
     */
    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
