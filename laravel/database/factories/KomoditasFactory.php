<?php

namespace Database\Factories;

use App\Models\Komoditas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Komoditas>
 */
class KomoditasFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => fake()->unique()->randomElement(['Beras', 'Jagung', 'Cabai', 'Tomat', 'Kentang']),
            'satuan' => 'kg',
            'kode_sumber_harga' => null,
            'aktif' => true,
        ];
    }
}
