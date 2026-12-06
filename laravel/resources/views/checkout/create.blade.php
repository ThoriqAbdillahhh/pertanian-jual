@extends('layouts.publik')

@section('title', 'Checkout')

@section('content')
    <h1>Checkout</h1>
    <p>Kelompok tani: {{ $kelompok->nama }}</p>
    <form method="post" action="{{ route('checkout.store') }}">
        @csrf
        <label><input type="radio" name="metode_pengiriman" value="ekspedisi" checked> Ekspedisi</label>
        <label><input type="radio" name="metode_pengiriman" value="self_pickup"> Ambil sendiri</label>
        <label>Alamat kirim<textarea name="alamat_kirim">{{ old('alamat_kirim') }}</textarea></label>
        @if($kelompok->alamat_titik_kumpul)
            <p>Titik kumpul: {{ $kelompok->alamat_titik_kumpul }}</p>
        @endif
        <p>Subtotal: Rp {{ number_format($subtotal, 0, ',', '.') }}</p>
        <p>Ongkir: Rp {{ number_format($kelompok->ongkir_manual, 0, ',', '.') }}</p>
        <button type="submit">Buat pesanan</button>
    </form>
@endsection
