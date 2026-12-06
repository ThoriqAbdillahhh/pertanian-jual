<?php

namespace Database\Factories;

use App\Models\KelompokTani;
use App\Models\Komoditas;
use App\Models\Produk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produk>
 */
class ProdukFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kelompok_tani_id' => KelompokTani::factory(),
            'komoditas_id' => Komoditas::factory(),
            'nama' => fake()->words(3, true),
            'deskripsi' => fake()->paragraph(),
            'spesifikasi_panen' => fake()->sentence(),
            'foto' => null,
            'harga_petani' => fake()->numberBetween(5000, 50000),
            'stok' => fake()->numberBetween(1, 100),
            'status' => 'aktif',
            'tanggal_panen' => fake()->date(),
        ];
    }
}
