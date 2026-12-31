<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Obat;
use Illuminate\Http\Request;

trait MemvalidasiKadaluarsa
{
    /**
     * Tanggal baru tidak boleh lampau, tetapi obat yang sudah kedaluwarsa
     * tetap bisa diedit selama tanggalnya tidak diubah.
     */
    protected function aturanKadaluarsa(Request $request, Obat $obat): array
    {
        $tidakDiubah = $request->input('expired_date') === $obat->expired_date?->format('Y-m-d');

        return $tidakDiubah
            ? ['nullable', 'date']
            : ['nullable', 'date', 'after_or_equal:today'];
    }
}
