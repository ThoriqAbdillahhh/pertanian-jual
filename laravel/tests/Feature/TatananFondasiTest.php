<?php

namespace Tests\Feature;

use App\Models\HalamanStatis;
use App\Models\HargaPasar;
use App\Models\KelompokTani;
use App\Models\Komoditas;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananItem;
use App\Models\Produk;
use App\Models\Tiket;
use App\Models\User;
use Database\Seeders\HalamanStatisSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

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

    public function test_harga_pasar_wilayah_dipilih_dan_sumbernya_ditampilkan(): void
    {
        $kelompok = KelompokTani::factory()->create([
            'wilayah' => 'Bandung',
            'status_verifikasi' => 'disetujui',
        ]);
        $komoditas = Komoditas::factory()->create(['nama' => 'Cabai']);
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => $komoditas->id,
            'nama' => 'Cabai Uji',
            'harga_petani' => 30000,
        ]);
        $hargaWilayah = HargaPasar::factory()->create([
            'komoditas_id' => $komoditas->id,
            'tanggal' => now()->subDay()->toDateString(),
            'harga' => 35000,
            'wilayah' => 'Bandung',
            'sumber' => 'Manual admin',
        ]);
        HargaPasar::factory()->create([
            'komoditas_id' => $komoditas->id,
            'tanggal' => now()->toDateString(),
            'harga' => 40000,
            'wilayah' => 'Nasional',
            'sumber' => 'Panel Harga Pangan Bapanas',
        ]);

        $this->assertTrue($hargaWilayah->is($produk->hargaPasarTerbaru()));

        $this->get('/katalog/'.$produk->id)
            ->assertOk()
            ->assertSee('Manual admin')
            ->assertSee('Bandung');
    }

    public function test_admin_dapat_membuka_form_input_harga_pasar_manual(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get('/admin/harga-pasars/create')
            ->assertOk()
            ->assertSee('Harga per satuan (Rp)')
            ->assertSee('Wilayah')
            ->assertSee('Sumber');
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

        $mismatchPayload = $payload;
        $mismatchPayload['gross_amount'] = (string) ((int) $gross + 1).'.00';
        $mismatchPayload['signature_key'] = hash(
            'sha512',
            $orderId.'200'.$mismatchPayload['gross_amount'].'test-server-key',
        );
        $this->post('/midtrans/notifikasi', $mismatchPayload)->assertStatus(422);

        $this->post('/midtrans/notifikasi', $payload)->assertOk();
        $this->post('/midtrans/notifikasi', $payload)->assertOk();

        $pesanan->refresh();
        $produk->refresh();
        $this->assertSame('dibayar_ditahan', $pesanan->status);
        $this->assertSame(3, $produk->stok);
    }

    public function test_pembeli_tidak_bisa_melihat_pesanan_pembeli_lain(): void
    {
        $this->seed(RoleSeeder::class);
        $pemilik = User::factory()->create();
        $pembeliLain = User::factory()->create();
        $pemilik->assignRole('pembeli');
        $pembeliLain->assignRole('pembeli');

        $kelompok = KelompokTani::factory()->create([
            'status_verifikasi' => 'disetujui',
        ]);
        $pesanan = Pesanan::create([
            'kode' => 'PJ-RAHASIA',
            'user_id' => $pemilik->id,
            'kelompok_tani_id' => $kelompok->id,
            'total' => 10000,
            'metode_pengiriman' => 'ekspedisi',
            'ongkir' => 0,
            'alamat_kirim' => 'Alamat',
            'status' => 'menunggu_pembayaran',
        ]);

        $this->actingAs($pembeliLain)
            ->get('/pesanan/'.$pesanan->id)
            ->assertForbidden();
    }

    public function test_keranjang_dengan_dua_kelompok_tani_ditolak_saat_checkout(): void
    {
        $this->seed(RoleSeeder::class);
        $pembeli = User::factory()->create();
        $pembeli->assignRole('pembeli');

        $kelompokPertama = KelompokTani::factory()->create(['status_verifikasi' => 'disetujui']);
        $kelompokKedua = KelompokTani::factory()->create(['status_verifikasi' => 'disetujui']);
        $komoditas = Komoditas::factory()->create();
        $produkPertama = Produk::factory()->create([
            'kelompok_tani_id' => $kelompokPertama->id,
            'komoditas_id' => $komoditas->id,
        ]);
        $produkKedua = Produk::factory()->create([
            'kelompok_tani_id' => $kelompokKedua->id,
            'komoditas_id' => $komoditas->id,
        ]);

        $this->actingAs($pembeli)
            ->post('/katalog/'.$produkPertama->id.'/keranjang', ['jumlah' => 1])
            ->assertRedirect('/keranjang');
        $this->actingAs($pembeli)
            ->post('/katalog/'.$produkKedua->id.'/keranjang', ['jumlah' => 1])
            ->assertRedirect()
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('keranjang_item', 1);
    }

    public function test_pembeli_dapat_membuat_dan_membalas_tiket(): void
    {
        $this->seed(RoleSeeder::class);
        $pembeli = User::factory()->create();
        $pembeli->assignRole('pembeli');

        $this->actingAs($pembeli)
            ->post('/dukung', [
                'kategori' => 'Pesanan',
                'subjek' => 'Pesanan belum dikirim',
            ])
            ->assertRedirect('/dukung');

        $tiket = Tiket::firstOrFail();

        $this->actingAs($pembeli)
            ->post('/dukung/tiket/'.$tiket->id.'/balasan', [
                'isi' => 'Mohon informasi status pesanan.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tiket_balasan', [
            'tiket_id' => $tiket->id,
            'user_id' => $pembeli->id,
        ]);
    }

    public function test_pembeli_hanya_bisa_mengulas_item_setelah_diterima(): void
    {
        $this->seed(RoleSeeder::class);
        $pembeli = User::factory()->create();
        $pembeli->assignRole('pembeli');
        $pembeliLain = User::factory()->create();
        $pembeliLain->assignRole('pembeli');

        $kelompok = KelompokTani::factory()->create(['status_verifikasi' => 'disetujui']);
        $komoditas = Komoditas::factory()->create();
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => $komoditas->id,
        ]);
        $pesanan = Pesanan::create([
            'kode' => 'PJ-ULASAN',
            'user_id' => $pembeli->id,
            'kelompok_tani_id' => $kelompok->id,
            'total' => 10000,
            'metode_pengiriman' => 'ekspedisi',
            'ongkir' => 0,
            'alamat_kirim' => 'Alamat',
            'status' => 'dikirim',
        ]);
        $item = PesananItem::create([
            'pesanan_id' => $pesanan->id,
            'produk_id' => $produk->id,
            'jumlah' => 1,
            'harga_satuan' => 10000,
        ]);

        $this->actingAs($pembeli)
            ->post('/pesanan-item/'.$item->id.'/ulasan', [
                'rating' => 5,
                'isi' => 'Barang segar.',
            ])
            ->assertStatus(422);

        $this->actingAs($pembeliLain)
            ->post('/pesanan-item/'.$item->id.'/ulasan', [
                'rating' => 4,
            ])
            ->assertForbidden();

        $pesanan->update(['status' => 'diterima']);

        $this->actingAs($pembeli)
            ->post('/pesanan-item/'.$item->id.'/ulasan', [
                'rating' => 5,
                'isi' => 'Barang segar.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ulasan', [
            'pesanan_item_id' => $item->id,
            'user_id' => $pembeli->id,
            'rating' => 5,
        ]);

        $this->actingAs($pembeli)
            ->post('/pesanan-item/'.$item->id.'/ulasan', [
                'rating' => 4,
            ])
            ->assertStatus(422);

        $this->get('/katalog/'.$produk->id)
            ->assertOk()
            ->assertSee('Barang segar');
    }

    public function test_alur_end_to_end_sampai_dana_diteruskan(): void
    {
        $this->seed(RoleSeeder::class);

        $pembeli = User::factory()->create();
        $pembeli->assignRole('pembeli');
        $petani = User::factory()->create();
        $petani->assignRole('petani');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $kelompok = KelompokTani::factory()->create([
            'user_id' => $petani->id,
            'status_verifikasi' => 'disetujui',
            'ongkir_manual' => 5000,
        ]);
        $komoditas = Komoditas::factory()->create();
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => $komoditas->id,
            'harga_petani' => 10000,
            'stok' => 3,
        ]);

        $this->actingAs($pembeli)
            ->post('/katalog/'.$produk->id.'/keranjang', ['jumlah' => 1])
            ->assertRedirect('/keranjang');

        $this->actingAs($pembeli)
            ->post('/checkout', [
                'metode_pengiriman' => 'ekspedisi',
                'alamat_kirim' => 'Jl. Pengujian 123',
            ])
            ->assertRedirect();

        $pesanan = Pesanan::firstOrFail();
        $gross = (string) $pesanan->total;
        config(['services.midtrans.server_key' => 'test-server-key']);
        $payload = [
            'order_id' => $pesanan->kode,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => hash('sha512', $pesanan->kode.'200'.$gross.'test-server-key'),
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-e2e',
        ];

        $this->post('/midtrans/notifikasi', $payload)->assertOk();
        $pesanan->refresh();
        $produk->refresh();
        $this->assertSame('dibayar_ditahan', $pesanan->status);
        $this->assertSame(2, $produk->stok);

        $this->actingAs($petani)
            ->post('/pesanan/'.$pesanan->id.'/dikirim')
            ->assertRedirect();
        $pesanan->refresh();
        $this->assertSame('dikirim', $pesanan->status);
        $this->assertNotNull($pesanan->dikirim_pada);

        $this->actingAs($pembeli)
            ->post('/pesanan/'.$pesanan->id.'/terima')
            ->assertRedirect();
        $pesanan->refresh();
        $this->assertSame('diterima', $pesanan->status);

        $item = PesananItem::where('pesanan_id', $pesanan->id)->firstOrFail();
        $this->actingAs($pembeli)
            ->post('/pesanan-item/'.$item->id.'/ulasan', [
                'rating' => 5,
                'isi' => 'Pengujian end-to-end berhasil.',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/pesanan/'.$pesanan->id.'/teruskan-dana')
            ->assertRedirect();
        $pesanan->refresh();

        $this->assertSame('dana_diteruskan', $pesanan->status);
        $this->assertSame($admin->id, $pesanan->dana_diteruskan_oleh);
        $this->assertNotNull($pesanan->dana_diteruskan_pada);
        $this->assertDatabaseHas('ulasan', [
            'pesanan_item_id' => $item->id,
            'rating' => 5,
        ]);
    }

    public function test_penerusan_dana_hanya_oleh_admin_setelah_pesanan_diterima(): void
    {
        $this->seed(RoleSeeder::class);

        $pembeli = User::factory()->create();
        $pembeli->assignRole('pembeli');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $kelompok = KelompokTani::factory()->create();
        $pesanan = Pesanan::create([
            'kode' => 'PL-STATUS-UJI',
            'user_id' => $pembeli->id,
            'kelompok_tani_id' => $kelompok->id,
            'total' => 10000,
            'metode_pengiriman' => 'ekspedisi',
            'status' => 'dikirim',
        ]);

        $this->actingAs($pembeli)
            ->post('/pesanan/'.$pesanan->id.'/teruskan-dana')
            ->assertForbidden();

        $this->actingAs($admin)
            ->post('/pesanan/'.$pesanan->id.'/teruskan-dana')
            ->assertSessionHasErrors('pesanan');

        $this->assertDatabaseHas('pesanan', [
            'id' => $pesanan->id,
            'status' => 'dikirim',
            'dana_diteruskan_oleh' => null,
            'dana_diteruskan_pada' => null,
        ]);
    }

    public function test_admin_melihat_aksi_penerusan_dana_di_daftar_pesanan_filament(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $pembeli = User::factory()->create();
        $kelompok = KelompokTani::factory()->create();
        Pesanan::create([
            'kode' => 'PL-FILAMENT-UJI',
            'user_id' => $pembeli->id,
            'kelompok_tani_id' => $kelompok->id,
            'total' => 10000,
            'metode_pengiriman' => 'ekspedisi',
            'status' => 'diterima',
        ]);

        $this->actingAs($admin)
            ->get('/admin/pesanans')
            ->assertOk()
            ->assertSee('Teruskan dana');
    }

    public function test_panel_petani_mengelola_produk_milik_kelompoknya_saja(): void
    {
        $this->seed(RoleSeeder::class);

        $petani = User::factory()->create();
        $petani->assignRole('petani');
        $kelompokPetani = KelompokTani::factory()->create([
            'user_id' => $petani->id,
            'status_verifikasi' => 'disetujui',
        ]);
        $kelompokLain = KelompokTani::factory()->create([
            'status_verifikasi' => 'disetujui',
        ]);
        $komoditas = Komoditas::factory()->create();
        $produkPetani = Produk::factory()->create([
            'kelompok_tani_id' => $kelompokPetani->id,
            'komoditas_id' => $komoditas->id,
            'nama' => 'Produk Milik Petani',
        ]);
        $produkPetaniLain = Produk::factory()->create([
            'kelompok_tani_id' => $kelompokLain->id,
            'komoditas_id' => $komoditas->id,
            'nama' => 'Produk Milik Petani Lain',
        ]);

        $this->assertTrue(Gate::forUser($petani)->allows('update', $produkPetani));
        $this->assertFalse(Gate::forUser($petani)->allows('update', $produkPetaniLain));

        $this->actingAs($petani)
            ->get('/petani/produks')
            ->assertOk()
            ->assertSee('Produk Milik Petani')
            ->assertDontSee('Produk Milik Petani Lain');

        $this->actingAs($petani)
            ->get('/petani/produks/create')
            ->assertOk()
            ->assertSee('Harga jual petani');

        $this->actingAs($petani)
            ->get('/petani/produks/'.$produkPetaniLain->id.'/edit')
            ->assertNotFound();
    }

    public function test_panel_petani_memantau_pesanan_kelompoknya_saja(): void
    {
        $this->seed(RoleSeeder::class);

        $petani = User::factory()->create();
        $petani->assignRole('petani');
        $kelompokPetani = KelompokTani::factory()->create(['user_id' => $petani->id]);
        $kelompokLain = KelompokTani::factory()->create();
        $pembeli = User::factory()->create();
        $pesananPetani = Pesanan::create([
            'kode' => 'PJ-PESANAN-PETANI',
            'user_id' => $pembeli->id,
            'kelompok_tani_id' => $kelompokPetani->id,
            'total' => 10000,
            'metode_pengiriman' => 'ekspedisi',
            'status' => 'dibayar_ditahan',
        ]);
        Pesanan::create([
            'kode' => 'PJ-PESANAN-ORANG-LAIN',
            'user_id' => $pembeli->id,
            'kelompok_tani_id' => $kelompokLain->id,
            'total' => 10000,
            'metode_pengiriman' => 'ekspedisi',
            'status' => 'dibayar_ditahan',
        ]);

        $this->actingAs($petani)
            ->get('/petani/pesanan-masuk')
            ->assertOk()
            ->assertSee('PJ-PESANAN-PETANI')
            ->assertSee('Tandai dikirim')
            ->assertDontSee('PJ-PESANAN-ORANG-LAIN');

        $this->assertTrue($pesananPetani->tandaiDikirim());
        $this->assertSame('dikirim', $pesananPetani->fresh()->status);
    }

    public function test_checkout_menghitung_pesanan_menunggu_sebagai_reservasi_stok(): void
    {
        $this->seed(RoleSeeder::class);
        $kelompok = KelompokTani::factory()->create(['status_verifikasi' => 'disetujui']);
        $komoditas = Komoditas::factory()->create();
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => $komoditas->id,
            'stok' => 5,
        ]);
        $pembeliSatu = User::factory()->create();
        $pembeliSatu->assignRole('pembeli');
        $pembeliDua = User::factory()->create();
        $pembeliDua->assignRole('pembeli');

        $this->actingAs($pembeliSatu)
            ->post('/katalog/'.$produk->id.'/keranjang', ['jumlah' => 3])
            ->assertRedirect('/keranjang');
        $this->post('/checkout', [
            'metode_pengiriman' => 'ekspedisi',
            'alamat_kirim' => 'Alamat pembeli satu',
        ])->assertRedirect();

        $this->actingAs($pembeliDua)
            ->post('/katalog/'.$produk->id.'/keranjang', ['jumlah' => 3])
            ->assertRedirect('/keranjang');
        $this->post('/checkout', [
            'metode_pengiriman' => 'ekspedisi',
            'alamat_kirim' => 'Alamat pembeli dua',
        ])->assertStatus(422);

        $this->assertSame(1, Pesanan::where('status', 'menunggu_pembayaran')->count());
    }

    public function test_checkout_membuat_snap_dan_pembeli_dapat_melanjutkan_sesi_yang_sama(): void
    {
        $this->seed(RoleSeeder::class);
        $pembeli = User::factory()->create();
        $pembeli->assignRole('pembeli');
        $kelompok = KelompokTani::factory()->create([
            'status_verifikasi' => 'disetujui',
            'ongkir_manual' => 5000,
        ]);
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => Komoditas::factory()->create()->id,
            'harga_petani' => 10000,
        ]);
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-uji',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v3/redirection/snap-token-uji',
            ], 201),
        ]);

        $this->actingAs($pembeli)
            ->post('/katalog/'.$produk->id.'/keranjang', ['jumlah' => 2])
            ->assertRedirect('/keranjang');

        $this->post('/checkout', [
            'metode_pengiriman' => 'ekspedisi',
            'alamat_kirim' => 'Alamat pembeli',
        ])->assertRedirect('https://app.sandbox.midtrans.com/snap/v3/redirection/snap-token-uji');

        $pesanan = Pesanan::firstOrFail();
        $this->get('/pesanan/'.$pesanan->id)
            ->assertOk()
            ->assertSee('Lanjutkan pembayaran');

        $this->post('/pesanan/'.$pesanan->id.'/bayar')
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v3/redirection/snap-token-uji');

        Http::assertSentCount(1);
        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $request['transaction_details']['gross_amount'] === 25000
            && collect($request['item_details'])->sum(fn (array $item) => $item['price'] * $item['quantity']) === 25000
            && $request['callbacks']['finish'] === route('pesanan.show', $pesanan)
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('sandbox-server-key:')));
        $this->assertSame('snap-token-uji', $pesanan->pembayaran->fresh()->referensi);
    }

    public function test_pembeli_lain_tidak_dapat_meminta_sesi_snap_pesanan(): void
    {
        $this->seed(RoleSeeder::class);
        $pemilik = User::factory()->create();
        $pembeliLain = User::factory()->create();
        $kelompok = KelompokTani::factory()->create();
        $pesanan = Pesanan::create([
            'kode' => 'PJ-ORDER-PRIBADI',
            'user_id' => $pemilik->id,
            'kelompok_tani_id' => $kelompok->id,
            'total' => 10000,
            'metode_pengiriman' => 'self_pickup',
            'status' => 'menunggu_pembayaran',
        ]);
        Pembayaran::create([
            'pesanan_id' => $pesanan->id,
            'gateway' => 'midtrans',
            'status' => 'menunggu',
        ]);

        $this->actingAs($pembeliLain)
            ->post('/pesanan/'.$pesanan->id.'/bayar')
            ->assertForbidden();
    }

    public function test_checkout_menampilkan_gagal_gateway_dan_mempertahankan_pesanan_untuk_dicoba_lagi(): void
    {
        $this->seed(RoleSeeder::class);
        $pembeli = User::factory()->create();
        $pembeli->assignRole('pembeli');
        $kelompok = KelompokTani::factory()->create(['status_verifikasi' => 'disetujui']);
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => Komoditas::factory()->create()->id,
        ]);
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'error_messages' => ['Unauthorized'],
            ], 401),
        ]);

        $this->actingAs($pembeli)
            ->post('/katalog/'.$produk->id.'/keranjang', ['jumlah' => 1])
            ->assertRedirect('/keranjang');
        $this->post('/checkout', [
            'metode_pengiriman' => 'self_pickup',
        ])->assertRedirect();

        $pesanan = Pesanan::firstOrFail();
        $this->get('/pesanan/'.$pesanan->id)
            ->assertOk()
            ->assertSee('Transaksi pembayaran gagal disiapkan')
            ->assertSee('Lanjutkan pembayaran');

        $this->assertSame('menunggu_pembayaran', $pesanan->fresh()->status);
        $this->assertSame('menunggu', $pesanan->pembayaran->status);
    }

    public function test_capture_midtrans_harus_disetujui_sebelum_stok_dikurangi(): void
    {
        $kelompok = KelompokTani::factory()->create();
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => Komoditas::factory()->create()->id,
            'stok' => 4,
        ]);
        $pesanan = Pesanan::create([
            'kode' => 'PJ-CAPTURE-UJI',
            'user_id' => User::factory()->create()->id,
            'kelompok_tani_id' => $kelompok->id,
            'total' => 10000,
            'metode_pengiriman' => 'self_pickup',
            'status' => 'menunggu_pembayaran',
        ]);
        PesananItem::create([
            'pesanan_id' => $pesanan->id,
            'produk_id' => $produk->id,
            'jumlah' => 1,
            'harga_satuan' => 10000,
        ]);
        Pembayaran::create([
            'pesanan_id' => $pesanan->id,
            'gateway' => 'midtrans',
            'status' => 'menunggu',
        ]);
        config(['services.midtrans.server_key' => 'test-server-key']);
        $gross = (string) $pesanan->total;
        $payload = [
            'order_id' => $pesanan->kode,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => hash('sha512', $pesanan->kode.'200'.$gross.'test-server-key'),
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
            'transaction_id' => 'midtrans-capture-uji',
        ];

        $this->post('/midtrans/notifikasi', $payload)->assertOk();
        $this->assertSame('menunggu_pembayaran', $pesanan->fresh()->status);
        $this->assertSame(4, $produk->fresh()->stok);

        $payload['fraud_status'] = 'accept';
        $this->post('/midtrans/notifikasi', $payload)->assertOk();
        $this->assertSame('dibayar_ditahan', $pesanan->fresh()->status);
        $this->assertSame(3, $produk->fresh()->stok);
    }

    public function test_pembayaran_memberi_notifikasi_ketika_stok_melewati_ambang_menipis(): void
    {
        $petani = User::factory()->create();
        $kelompok = KelompokTani::factory()->create(['user_id' => $petani->id]);
        $komoditas = Komoditas::factory()->create(['satuan' => 'kg']);
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => $komoditas->id,
            'nama' => 'Cabai Uji',
            'stok' => 6,
        ]);
        $pembeli = User::factory()->create();
        $pesanan = Pesanan::create([
            'kode' => 'PJ-STOK-MENIPIS',
            'user_id' => $pembeli->id,
            'kelompok_tani_id' => $kelompok->id,
            'total' => 10000,
            'metode_pengiriman' => 'ekspedisi',
            'status' => 'menunggu_pembayaran',
        ]);
        PesananItem::create([
            'pesanan_id' => $pesanan->id,
            'produk_id' => $produk->id,
            'jumlah' => 1,
            'harga_satuan' => 10000,
        ]);
        Pembayaran::create([
            'pesanan_id' => $pesanan->id,
            'gateway' => 'midtrans',
            'status' => 'menunggu',
        ]);
        config([
            'services.midtrans.server_key' => 'test-server-key',
            'stok.menipis_ambang' => 5,
        ]);
        $gross = (string) $pesanan->total;
        $payload = [
            'order_id' => $pesanan->kode,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => hash('sha512', $pesanan->kode.'200'.$gross.'test-server-key'),
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-stok-menipis',
        ];

        $this->post('/midtrans/notifikasi', $payload)->assertOk();
        $this->post('/midtrans/notifikasi', $payload)->assertOk();

        $this->assertSame(5, $produk->fresh()->stok);
        $notification = $petani->notifications()->firstOrFail();
        $this->assertSame('Stok produk menipis', $notification->data['title']);
        $this->assertSame(1, $petani->notifications()->count());
    }

    public function test_pesanan_dikirim_di_auto_konfirmasi_setelah_tujuh_hari(): void
    {
        $pembeli = User::factory()->create();
        $kelompok = KelompokTani::factory()->create();
        $sudahWaktunya = Pesanan::create([
            'kode' => 'PL-AUTO-DUE',
            'user_id' => $pembeli->id,
            'kelompok_tani_id' => $kelompok->id,
            'total' => 10000,
            'metode_pengiriman' => 'ekspedisi',
            'status' => 'dikirim',
            'dikirim_pada' => now()->subDays(7)->subSecond(),
        ]);
        $belumWaktunya = Pesanan::create([
            'kode' => 'PL-AUTO-EARLY',
            'user_id' => $pembeli->id,
            'kelompok_tani_id' => $kelompok->id,
            'total' => 10000,
            'metode_pengiriman' => 'ekspedisi',
            'status' => 'dikirim',
            'dikirim_pada' => now()->subDays(7)->addSecond(),
        ]);

        $this->artisan('pesanan:auto-konfirmasi')
            ->assertSuccessful();

        $this->assertSame('diterima', $sudahWaktunya->fresh()->status);
        $this->assertSame('dikirim', $belumWaktunya->fresh()->status);
    }

    public function test_auto_konfirmasi_menolak_batas_hari_yang_tidak_valid(): void
    {
        config(['pesanan.auto_konfirmasi_hari' => 0]);

        $this->artisan('pesanan:auto-konfirmasi')
            ->assertExitCode(1);
    }

    public function test_pengunjung_tanpa_login_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/keranjang')
            ->assertRedirect('/masuk');
    }

    public function test_login_dibatasi_lima_per_menit(): void
    {
        $payload = [
            'email' => 'gagal@example.test',
            'password' => 'salah',
        ];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/masuk')->post('/masuk', $payload)->assertRedirect('/masuk');
        }

        $this->post('/masuk', $payload)->assertStatus(429);
    }

    public function test_checkout_dibatasi_sepuluh_per_menit(): void
    {
        $this->seed(RoleSeeder::class);
        $pembeli = User::factory()->create();
        $pembeli->assignRole('pembeli');

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->actingAs($pembeli)
                ->from('/checkout')
                ->post('/checkout', [])
                ->assertRedirect('/checkout');
        }

        $this->actingAs($pembeli)
            ->post('/checkout', [])
            ->assertStatus(429);
    }

    public function test_dokumen_pengajuan_petani_disimpan_di_disk_private(): void
    {
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create();
        $user->assignRole('pembeli');

        $this->actingAs($user)
            ->post('/petani-mitra/pengajuan', [
                'nama' => 'Kelompok Uji',
                'wilayah' => 'Bandung',
                'alamat_titik_kumpul' => 'Balai desa',
                'dokumen_verifikasi' => UploadedFile::fake()->create(
                    'dokumen.pdf',
                    100,
                    'application/pdf',
                ),
            ])
            ->assertRedirect();

        $path = KelompokTani::where('user_id', $user->id)->value('dokumen_verifikasi');

        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_pengajuan_menolak_dokumen_dengan_tipe_yang_tidak_diizinkan(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('pembeli');

        $this->actingAs($user)
            ->from('/petani-mitra/pengajuan')
            ->post('/petani-mitra/pengajuan', [
                'nama' => 'Kelompok Uji',
                'wilayah' => 'Bandung',
                'alamat_titik_kumpul' => 'Balai desa',
                'dokumen_verifikasi' => UploadedFile::fake()->create(
                    'dokumen.php',
                    100,
                    'application/x-php',
                ),
            ])
            ->assertRedirect('/petani-mitra/pengajuan')
            ->assertSessionHasErrors('dokumen_verifikasi');

        $this->assertDatabaseCount('kelompok_tani', 0);
    }

    public function test_produk_dari_kelompok_belum_disetujui_tidak_bisa_dilihat_atau_dimasukkan_keranjang(): void
    {
        $this->seed(RoleSeeder::class);
        $pembeli = User::factory()->create();
        $pembeli->assignRole('pembeli');
        $kelompok = KelompokTani::factory()->create(['status_verifikasi' => 'menunggu']);
        $komoditas = Komoditas::factory()->create();
        $produk = Produk::factory()->create([
            'kelompok_tani_id' => $kelompok->id,
            'komoditas_id' => $komoditas->id,
            'status' => 'aktif',
        ]);

        $this->get('/katalog/'.$produk->id)->assertNotFound();

        $this->actingAs($pembeli)
            ->post('/katalog/'.$produk->id.'/keranjang', ['jumlah' => 1])
            ->assertRedirect()
            ->assertSessionHasErrors('produk');

        $this->assertDatabaseCount('keranjang_item', 0);
    }

    public function test_webhook_ditolak_jika_server_key_tidak_dikonfigurasi(): void
    {
        config(['services.midtrans.server_key' => null]);

        $this->post('/midtrans/notifikasi', [])
            ->assertStatus(503);
    }
}
