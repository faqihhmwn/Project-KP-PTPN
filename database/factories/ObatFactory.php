<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Obat>
 */
class ObatFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_obat' => strtoupper(fake()->unique()->lexify('OBAT ??????')),
            'jenis_obat' => 'TABLET',
            'satuan' => 'tablet',
            'harga_satuan' => 1500.50,
            'stok_awal' => 100,
            'stok_sisa' => 100,
        ];
    }
}
