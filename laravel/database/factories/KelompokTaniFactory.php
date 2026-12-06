<?php

namespace Database\Factories;

use App\Models\KelompokTani;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KelompokTani>
 */
class KelompokTaniFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nama' => 'Kelompok Tani '.fake()->words(2, true),
            'wilayah' => fake()->city(),
            'alamat_titik_kumpul' => fake()->address(),
            'status_verifikasi' => 'menunggu',
            'dokumen_verifikasi' => null,
            'catatan_admin' => null,
        ];
    }
}
