<?php

namespace App\Http\Controllers;

use App\Models\KelompokTani;
use App\Models\KeranjangItem;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananItem;
use App\Models\Produk;
use App\Services\MidtransSnapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $items = KeranjangItem::with('produk.kelompokTani', 'produk.komoditas')
            ->where('user_id', $request->user()->id)
            ->get();

        if ($items->isEmpty()) {
            return redirect()->route('katalog.index');
        }

        $groupIds = $items->pluck('produk.kelompok_tani_id')->unique();
        if ($groupIds->count() !== 1) {
            return redirect()->route('keranjang.index')->withErrors([
                'keranjang' => 'Keranjang harus dipisah per kelompok tani.',
            ]);
        }

        $kelompok = $items->first()->produk->kelompokTani;
        $subtotal = $items->sum(fn ($item) => $item->jumlah * $item->produk->harga_petani);

        return view('checkout.create', compact('items', 'kelompok', 'subtotal'));
    }

    public function store(Request $request, MidtransSnapService $midtrans): RedirectResponse
    {
        $data = $request->validate([
            'metode_pengiriman' => ['required', 'in:ekspedisi,self_pickup'],
            'alamat_kirim' => ['nullable', 'required_if:metode_pengiriman,ekspedisi', 'string', 'max:2000'],
        ]);

        $pesanan = DB::transaction(function () use ($request, $data) {
            $items = KeranjangItem::with('produk')
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                abort(422, 'Keranjang kosong.');
            }

            $groupIds = $items->pluck('produk.kelompok_tani_id')->unique();
            if ($groupIds->count() !== 1) {
                abort(422, 'Keranjang harus dipisah per kelompok tani.');
            }

            $kelompokId = $groupIds->first();
            $kelompok = KelompokTani::lockForUpdate()->findOrFail($kelompokId);
            if ($kelompok->status_verifikasi !== 'disetujui') {
                abort(422, 'Kelompok tani belum disetujui untuk berjualan.');
            }
            $ongkir = $data['metode_pengiriman'] === 'ekspedisi' ? $kelompok->ongkir_manual : 0;
            $subtotal = 0;

            foreach ($items as $item) {
                $produk = Produk::lockForUpdate()->findOrFail($item->produk_id);
                $stokDipesan = PesananItem::query()
                    ->where('produk_id', $produk->id)
                    ->whereHas('pesanan', fn ($query) => $query->where('status', 'menunggu_pembayaran'))
                    ->lockForUpdate()
                    ->get(['jumlah'])
                    ->sum('jumlah');

                if ($produk->status !== 'aktif' || $produk->stok - $stokDipesan < $item->jumlah) {
                    abort(422, 'Stok produk tidak mencukupi.');
                }
                $subtotal += $produk->harga_petani * $item->jumlah;
            }

            $pesanan = Pesanan::create([
                'kode' => 'PJ-'.Str::upper(Str::random(10)),
                'user_id' => $request->user()->id,
                'kelompok_tani_id' => $kelompokId,
                'total' => $subtotal + $ongkir,
                'metode_pengiriman' => $data['metode_pengiriman'],
                'ongkir' => $ongkir,
                'alamat_kirim' => $data['alamat_kirim'] ?? null,
                'status' => 'menunggu_pembayaran',
            ]);

            foreach ($items as $item) {
                $produk = $item->produk;
                PesananItem::create([
                    'pesanan_id' => $pesanan->id,
                    'produk_id' => $produk->id,
                    'jumlah' => $item->jumlah,
                    'harga_satuan' => $produk->harga_petani,
                    'harga_pasar_snapshot' => $produk->hargaPasarTerbaru()?->harga,
                ]);
            }

            Pembayaran::create([
                'pesanan_id' => $pesanan->id,
                'gateway' => 'midtrans',
                'status' => 'menunggu',
            ]);
            KeranjangItem::where('user_id', $request->user()->id)->delete();

            return $pesanan;
        });

        try {
            return redirect()->away($midtrans->createOrReuse($pesanan));
        } catch (RuntimeException $exception) {
            return redirect()->route('pesanan.show', $pesanan)
                ->withErrors(['pembayaran' => $exception->getMessage()]);
        }
    }
}
