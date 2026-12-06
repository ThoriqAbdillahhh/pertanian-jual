<?php

namespace App\Http\Controllers;

use App\Models\Komoditas;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KatalogController extends Controller
{
    public function index(Request $request): View
    {
        $produk = Produk::query()
            ->with(['kelompokTani', 'komoditas'])
            ->where('status', 'aktif')
            ->whereHas('kelompokTani', fn ($query) => $query->where('status_verifikasi', 'disetujui'))
            ->when($request->filled('komoditas'), fn ($query) => $query->where('komoditas_id', $request->integer('komoditas')))
            ->when($request->filled('wilayah'), fn ($query) => $query->whereHas(
                'kelompokTani',
                fn ($group) => $group->where('wilayah', 'like', '%'.$request->string('wilayah').'%',
                )))
            ->when($request->filled('q'), fn ($query) => $query->where(
                'nama',
                'like',
                '%'.$request->string('q').'%',
            ))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('katalog.index', [
            'produk' => $produk,
            'komoditas' => Komoditas::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function show(Produk $produk): View
    {
        abort_unless(
            $produk->status === 'aktif'
                && $produk->kelompokTani?->status_verifikasi === 'disetujui',
            404,
        );

        $produk->load([
            'kelompokTani',
            'komoditas',
            'ulasan.pembeli',
        ]);

        return view('katalog.detail', ['produk' => $produk]);
    }
}
