<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\MidtransSnapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PesananController extends Controller
{
    public function show(Request $request, Pesanan $pesanan): View
    {
        abort_unless($pesanan->user_id === $request->user()->id, 403);
        $pesanan->load(['item.produk', 'item.ulasan', 'kelompokTani', 'pembayaran', 'penerusDana']);

        return view('pesanan.show', ['pesanan' => $pesanan]);
    }

    public function bayar(Request $request, Pesanan $pesanan, MidtransSnapService $midtrans): RedirectResponse
    {
        abort_unless($pesanan->user_id === $request->user()->id, 403);

        try {
            return redirect()->away($midtrans->createOrReuse($pesanan));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['pembayaran' => $exception->getMessage()]);
        }
    }

    public function dikirim(Request $request, Pesanan $pesanan): RedirectResponse
    {
        abort_unless($request->user()->hasRole('petani'), 403);
        abort_unless($pesanan->kelompokTani->user_id === $request->user()->id, 403);

        if (! $pesanan->tandaiDikirim()) {
            return back()->withErrors([
                'pesanan' => 'Pesanan hanya dapat ditandai dikirim setelah pembayaran berhasil.',
            ]);
        }

        return back()->with('success', 'Status pesanan diperbarui menjadi dikirim.');
    }

    public function terima(Request $request, Pesanan $pesanan): RedirectResponse
    {
        abort_unless($pesanan->user_id === $request->user()->id, 403);

        if ($pesanan->status === 'dikirim') {
            $pesanan->update(['status' => 'diterima']);
        }

        return back()->with('success', 'Barang telah diterima.');
    }

    public function teruskanDana(Request $request, Pesanan $pesanan): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $diteruskan = $pesanan->teruskanDanaOleh($request->user());

        if (! $diteruskan) {
            return back()->withErrors([
                'pesanan' => 'Dana hanya dapat diteruskan setelah pesanan diterima.',
            ]);
        }

        return back()->with('success', 'Penerusan dana berhasil dicatat.');
    }
}
