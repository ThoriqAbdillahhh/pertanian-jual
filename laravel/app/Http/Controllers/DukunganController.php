<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Tiket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DukunganController extends Controller
{
    public function create(Request $request): View
    {
        $jawabanFaq = null;
        if ($request->filled('subjek')) {
            $keywords = collect(preg_split('/\s+/', $request->string('subjek')));
            $jawabanFaq = Faq::where('aktif', true)
                ->get()
                ->first(fn ($faq) => $keywords->contains(fn ($word) => str_contains(
                    strtolower($faq->kata_kunci),
                    strtolower($word),
                )));
        }

        return view('dukungan.create', ['jawabanFaq' => $jawabanFaq]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kategori' => ['required', 'string', 'max:255'],
            'subjek' => ['required', 'string', 'max:255'],
            'pesanan_id' => ['nullable', 'integer', 'exists:pesanan,id'],
        ]);

        Tiket::create([
            'user_id' => $request->user()->id,
            'kategori' => $data['kategori'],
            'subjek' => $data['subjek'],
            'pesanan_id' => $data['pesanan_id'] ?? null,
            'status' => 'baru',
        ]);

        return redirect()->route('dukung.create')->with('success', 'Tiket dukungan telah dibuka.');
    }
}
