@extends('layouts.publik')

@section('title', $produk->nama)

@section('content')
    <h1>{{ $produk->nama }}</h1>
    @if($produk->foto)<img src="{{ asset('storage/'.$produk->foto) }}" alt="{{ $produk->nama }}">@endif
    <p>{{ $produk->deskripsi }}</p>
    <h2>Spesifikasi panen</h2>
    <p>{{ $produk->spesifikasi_panen ?? 'Belum ada spesifikasi.' }}</p>
    <p>Lokasi: {{ $produk->kelompokTani->wilayah }}</p>
    <p>Titik kumpul: {{ $produk->kelompokTani->alamat_titik_kumpul }}</p>

    <h2>Perbandingan Harga</h2>
    <p>Petani: Rp {{ number_format($produk->harga_petani, 0, ',', '.') }}/{{ $produk->komoditas->satuan }}</p>
    @if($produk->hargaPasarTerbaru())
        <p>Pasar: Rp {{ number_format($produk->hargaPasarTerbaru()->harga, 0, ',', '.') }}/{{ $produk->komoditas->satuan }}</p>
        <p>Selisih: Rp {{ number_format($produk->selisih, 0, ',', '.') }}</p>
    @else
        <p>Data harga pasar belum tersedia</p>
    @endif
@endsection
