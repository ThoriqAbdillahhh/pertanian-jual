<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Pesanan;
use App\Models\Tiket;
use App\Models\TiketBalasan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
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

        $tiketSaya = Tiket::where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('dukungan.create', [
            'jawabanFaq' => $jawabanFaq,
            'tiketSaya' => $tiketSaya,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kategori' => ['required', 'string', 'max:255'],
            'subjek' => ['required', 'string', 'max:255'],
            'pesanan_id' => ['nullable', 'integer', 'exists:pesanan,id'],
        ]);

        $pesananId = $data['pesanan_id'] ?? null;
        if ($pesananId && ! Pesanan::whereKey($pesananId)
            ->where('user_id', $request->user()->id)
            ->exists()) {
            abort(403);
        }

        Tiket::create([
            'user_id' => $request->user()->id,
            'kategori' => $data['kategori'],
            'subjek' => $data['subjek'],
            'pesanan_id' => $pesananId,
            'status' => 'baru',
        ]);

        return redirect()->route('dukung.create')->with('success', 'Tiket dukungan telah dibuka.');
    }

    public function show(Request $request, Tiket $tiket): View
    {
        abort_unless(
            $tiket->user_id === $request->user()->id || $request->user()->hasRole('admin'),
            403,
        );

        $tiket->load(['balasan.user']);

        return view('dukungan.show', ['tiket' => $tiket]);
    }

    public function reply(Request $request, Tiket $tiket): RedirectResponse
    {
        abort_unless(
            $tiket->user_id === $request->user()->id || $request->user()->hasRole('admin'),
            403,
        );

        $data = $request->validate([
            'isi' => ['required', 'string', 'max:5000'],
        ]);

        TiketBalasan::create([
            'tiket_id' => $tiket->id,
            'user_id' => $request->user()->id,
            'isi' => $data['isi'],
        ]);

        $tiket->update([
            'status' => $request->user()->hasRole('admin') ? 'diproses' : 'baru',
        ]);

        if ($request->user()->hasRole('admin')) {
            Mail::raw(
                'Ada balasan baru pada tiket dukungan: '.$tiket->subjek,
                fn ($message) => $message->to($tiket->pembuat->email)->subject('Balasan Tiket Dukungan'),
            );
        } else {
            User::role('admin')->each(function (User $admin) use ($tiket): void {
                Mail::raw(
                    'Tiket dukungan baru atau diperbarui: '.$tiket->subjek,
                    fn ($message) => $message->to($admin->email)->subject('Tiket Dukungan'),
                );
            });
        }

        return back()->with('success', 'Balasan dikirim.');
    }
}
