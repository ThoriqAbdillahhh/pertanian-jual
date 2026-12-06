<?php

namespace App\Http\Controllers;

use App\Models\PesananItem;
use App\Models\Ulasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UlasanController extends Controller
{
    public function store(Request $request, PesananItem $item): RedirectResponse
    {
        $item->loadMissing('pesanan');

        abort_unless(
            $item->pesanan->user_id === $request->user()->id,
            403,
        );

        if (! in_array($item->pesanan->status, ['diterima', 'dana_diteruskan'], true)) {
            abort(422, 'Ulasan hanya dapat diberikan setelah pesanan diterima.');
        }

        if (Ulasan::where('pesanan_item_id', $item->id)
            ->where('user_id', $request->user()->id)
            ->exists()) {
            abort(422, 'Ulasan untuk item ini sudah diberikan.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'isi' => ['nullable', 'string', 'max:2000'],
        ]);

        Ulasan::create([
            'pesanan_item_id' => $item->id,
            'user_id' => $request->user()->id,
            'rating' => $data['rating'],
            'isi' => $data['isi'] ?? null,
        ]);

        return back()->with('success', 'Ulasan berhasil dikirim.');
    }
}
