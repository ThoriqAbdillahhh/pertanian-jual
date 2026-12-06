<?php

namespace App\Http\Controllers;

use App\Models\KelompokTani;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PetaniApplicationController extends Controller
{
    public function create(): View
    {
        abort_unless(Auth::check(), 401);

        return view('petani.pengajuan', [
            'pengajuan' => Auth::user()->kelompokTani,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'wilayah' => ['required', 'string', 'max:255'],
            'alamat_titik_kumpul' => ['required', 'string', 'max:2000'],
            'dokumen_verifikasi' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $request->file('dokumen_verifikasi')->store('verifikasi', 'public');

        KelompokTani::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'nama' => $data['nama'],
                'wilayah' => $data['wilayah'],
                'alamat_titik_kumpul' => $data['alamat_titik_kumpul'],
                'dokumen_verifikasi' => $path,
                'status_verifikasi' => 'menunggu',
                'catatan_admin' => null,
            ],
        );

        return back()->with('success', 'Pengajuan petani telah dikirim dan sedang diperiksa.');
    }
}
