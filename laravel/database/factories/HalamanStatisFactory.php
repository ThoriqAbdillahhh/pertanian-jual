<?php

namespace Database\Factories;

use App\Models\HalamanStatis;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<HalamanStatis>
 */
class HalamanStatisFactory extends Factory
{
    public function definition(): array
    {
        $judul = fake()->sentence(4);

        return [
            'slug' => Str::slug($judul),
            'judul' => $judul,
            'isi' => fake()->paragraphs(3, true),
        ];
    }
}
