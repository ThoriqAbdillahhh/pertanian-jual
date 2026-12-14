<?php

namespace Database\Seeders;

use App\Models\HargaPasar;
use App\Models\KelompokTani;
use App\Models\Komoditas;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Database\Seeder;

class DataDemoSeeder extends Seeder
{
    public function run(): void
    {
        $padi = Komoditas::updateOrCreate(
            ['nama' => 'Padi'],
            ['satuan' => 'kg', 'kode_sumber_harga' => null, 'aktif' => true],
        );
        $cabai = Komoditas::updateOrCreate(
            ['nama' => 'Cabai Merah Keriting'],
            ['satuan' => 'kg', 'kode_sumber_harga' => '32', 'aktif' => true],
        );

        $petani = User::factory()->create([
            'name' => 'Petani Demo',
            'email' => 'petani@example.test',
        ]);
        $petani->syncRoles(['petani']);

        $kelompok = KelompokTani::factory()->create([
            'user_id' => $petani->id,
            'nama' => 'Kelompok Tani Sejahtera',
            'wilayah' => 'Bandung',
            'alamat_titik_kumpul' => 'Balai Desa Sukamaju',
            'status_verifikasi' => 'disetujui',
            'ongkir_manual' => 15000,
        ]);

        Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => $padi->id,
            'nama' => 'Padi Organik Premium',
            'harga_petani' => 9000,
            'stok' => 100,
        ]);
        Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => $cabai->id,
            'nama' => 'Cabai Merah Keriting Segar',
            'harga_petani' => 28000,
            'stok' => 50,
        ]);

        HargaPasar::updateOrCreate(
            [
                'komoditas_id' => $padi->id,
                'tanggal' => now()->toDateString(),
                'wilayah' => 'Nasional',
                'sumber' => 'manual',
            ],
            ['harga' => 12000],
        );
        HargaPasar::updateOrCreate(
            [
                'komoditas_id' => $cabai->id,
                'tanggal' => now()->toDateString(),
                'wilayah' => 'Nasional',
                'sumber' => 'manual',
            ],
            ['harga' => 35000],
        );
    }
}
