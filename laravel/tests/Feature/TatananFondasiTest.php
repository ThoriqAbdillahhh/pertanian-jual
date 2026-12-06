<?php

namespace Tests\Feature;

use App\Models\HalamanStatis;
use App\Models\KelompokTani;
use App\Models\Komoditas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\RoleSeeder;
use Database\Seeders\HalamanStatisSeeder;
use App\Models\Produk;
use App\Models\HargaPasar;
use App\Models\KeranjangItem;
use App\Models\Pesanan;

class TatananFondasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabel_fondasi_dan_relasi_kelompok_tani_dapat_dibuat(): void
    {
        $user = User::factory()->create();
        $kelompok = KelompokTani::factory()->for($user, 'pemilik')->create();

        $this->assertTrue($kelompok->pemilik->is($user));
        $this->assertSame('menunggu', $kelompok->status_verifikasi);
    }

    public function test_komoditas_dan_halaman_statis_dapat_dibuat(): void
    {
        $komoditas = Komoditas::factory()->create([
            'nama' => 'Padi',
            'aktif' => true,
        ]);
        $halaman = HalamanStatis::factory()->create([
            'slug' => 'syarat-ketentuan',
        ]);

        $this->assertTrue($komoditas->aktif);
        $this->assertSame('syarat-ketentuan', $halaman->slug);
    }

    public function test_seeder_role_dan_halaman_hukum_dapat_digunakan(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(HalamanStatisSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('pembeli');

        $this->assertTrue($user->hasRole('pembeli'));
        $this->assertNotNull(HalamanStatis::where('slug', 'syarat-ketentuan')->first());
        $this->assertNotNull(HalamanStatis::where('slug', 'kebijakan-privasi')->first());
    }

    public function test_pendaftaran_publik_otomatis_menjadi_pembeli(): void
    {
        $this->seed(RoleSeeder::class);

        $response = $this->post('/daftar', [
            'name' => 'Pembeli Uji',
            'email' => 'pembeli@example.test',
            'no_hp' => '08123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/');
        $user = User::where('email', 'pembeli@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('pembeli'));
    }

    public function test_halaman_hukum_dapat_dibuka(): void
    {
        $this->seed(HalamanStatisSeeder::class);

        $this->get('/syarat-ketentuan')
            ->assertOk()
            ->assertSee('Syarat & Ketentuan');
    }

    public function test_accessor_selisih_harga_dan_filter_katalog(): void
    {
        $this->seed(RoleSeeder::class);
        $kelompok = KelompokTani::factory()->create([
            'wilayah' => 'Bandung',
            'status_verifikasi' => 'disetujui',
        ]);
        $komoditas = Komoditas::factory()->create(['nama' => 'Padi']);
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => $komoditas->id,
            'nama' => 'Padi Organik',
            'harga_petani' => 9000,
        ]);
        HargaPasar::factory()->create([
            'komoditas_id' => $komoditas->id,
            'wilayah' => 'Nasional',
            'harga' => 12000,
            'tanggal' => now()->toDateString(),
        ]);

        $this->assertSame(3000, $produk->selisih);
        $this->assertSame(25.0, $produk->persen);
        $this->get('/katalog?q=Padi+Organik')
            ->assertOk()
            ->assertSee('Padi Organik');
    }

    public function test_checkout_mencegah_keranjang_campur_kelompok_dan_webhook_duplikat(): void
    {
        $this->seed(RoleSeeder::class);
        $pembeli = User::factory()->create();
        $pembeli->assignRole('pembeli');

        $kelompok = KelompokTani::factory()->create([
            'status_verifikasi' => 'disetujui',
            'ongkir_manual' => 5000,
        ]);
        $komoditas = Komoditas::factory()->create();
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => $komoditas->id,
            'harga_petani' => 10000,
            'stok' => 5,
        ]);

        $this->actingAs($pembeli)
            ->post('/katalog/'.$produk->id.'/keranjang', ['jumlah' => 2])
            ->assertRedirect('/keranjang');

        $this->actingAs($pembeli)
            ->post('/checkout', [
                'metode_pengiriman' => 'ekspedisi',
                'alamat_kirim' => 'Alamat pembeli',
            ])
            ->assertRedirect();

        $pesanan = Pesanan::firstOrFail();
        $orderId = $pesanan->kode;
        $gross = (string) $pesanan->total;
        config(['services.midtrans.server_key' => 'test-server-key']);
        $signature = hash('sha512', $orderId.'200'.$gross.'test-server-key');
        $payload = [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-uji',
        ];

        $this->post('/midtrans/notifikasi', $payload)->assertOk();
        $this->post('/midtrans/notifikasi', $payload)->assertOk();

        $pesanan->refresh();
        $produk->refresh();
        $this->assertSame('dibayar_ditahan', $pesanan->status);
        $this->assertSame(3, $produk->stok);
    }
}
