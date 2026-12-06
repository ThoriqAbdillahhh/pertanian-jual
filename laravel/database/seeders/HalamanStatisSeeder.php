<?php

namespace Database\Seeders;

use App\Models\HalamanStatis;
use Illuminate\Database\Seeder;

class HalamanStatisSeeder extends Seeder
{
    public function run(): void
    {
        HalamanStatis::updateOrCreate(
            ['slug' => 'syarat-ketentuan'],
            [
                'judul' => 'Syarat & Ketentuan',
                'isi' => '<p><strong>DRAFT - Perlu ditinjau.</strong> Syarat dan ketentuan penggunaan platform sedang disusun.</p>',
            ],
        );

        HalamanStatis::updateOrCreate(
            ['slug' => 'kebijakan-privasi'],
            [
                'judul' => 'Kebijakan Privasi',
                'isi' => '<p><strong>DRAFT - Perlu ditinjau.</strong> Kebijakan privasi penggunaan platform sedang disusun.</p>',
            ],
        );
    }
}
