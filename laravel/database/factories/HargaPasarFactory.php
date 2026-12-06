<?php

namespace Database\Factories;

use App\Models\HargaPasar;
use App\Models\Komoditas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HargaPasar>
 */
class HargaPasarFactory extends Factory
{
    public function definition(): array
    {
        return [
            'komoditas_id' => Komoditas::factory(),
            'tanggal' => now()->toDateString(),
            'harga' => fake()->numberBetween(5000, 50000),
            'wilayah' => 'Nasional',
            'sumber' => 'manual',
        ];
    }
}
