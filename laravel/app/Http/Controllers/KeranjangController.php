<?php

namespace App\Http\Controllers;

use App\Models\KeranjangItem;
use App\Models\Produk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    public function index(Request $request): View
    {
        $items = KeranjangItem::with(['produk.kelompokTani', 'produk.komoditas'])
            ->where('user_id', $request->user()->id)
            ->get();

        return view('keranjang.index', ['items' => $items]);
    }

    public function store(Request $request, Produk $produk): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        if ($produk->kelompokTani?->status_verifikasi !== 'disetujui') {
            return back()->withErrors(['produk' => 'Kelompok tani belum disetujui untuk berjualan.']);
        }

        if ($produk->status !== 'aktif' || $produk->stok < $data['jumlah']) {
            return back()->withErrors(['jumlah' => 'Stok produk tidak mencukupi.']);
        }

        $existing = KeranjangItem::where('user_id', $request->user()->id)->with('produk')->get();
        $groupId = $existing->first()?->produk->kelompok_tani_id;
        if ($groupId && $groupId !== $produk->kelompok_tani_id) {
            return back()->withErrors(['jumlah' => 'Keranjang hanya boleh berisi produk dari satu kelompok tani.']);
        }

        KeranjangItem::updateOrCreate(
            ['user_id' => $request->user()->id, 'produk_id' => $produk->id],
            ['jumlah' => $data['jumlah']],
        );

        return redirect()->route('keranjang.index')->with('success', 'Produk ditambahkan ke keranjang.');
    }

    public function destroy(Request $request, KeranjangItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 403);
        $item->delete();

        return back();
    }
}
