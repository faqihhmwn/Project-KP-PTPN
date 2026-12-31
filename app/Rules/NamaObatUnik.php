<?php

namespace App\Rules;

use App\Models\Obat;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nama obat unik per unit, tanpa membedakan huruf besar dan kecil.
 *
 * Obat yang sudah dihapus tidak dihitung: namanya boleh dipakai lagi dan menjadi obat baru
 * dengan stok serta riwayat sendiri. Riwayat obat lama tetap terhubung ke obat lama.
 */
class NamaObatUnik implements ValidationRule
{
    public function __construct(private ?int $unitId, private ?Obat $obat = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $nama = mb_strtoupper((string) $value);

        // Nama yang tidak diubah selalu lolos, agar data lama yang terlanjur ganda tetap bisa diedit
        if ($this->obat && mb_strtoupper($this->obat->nama_obat) === $nama) {
            return;
        }

        $sudahAda = Obat::where('unit_id', $this->unitId)
            ->whereRaw('UPPER(nama_obat) = ?', [$nama])
            ->when($this->obat, fn ($query) => $query->whereKeyNot($this->obat->id))
            ->exists();

        if ($sudahAda) {
            $fail('Obat dengan nama ini sudah ada di unit tersebut.');
        }
    }
}
