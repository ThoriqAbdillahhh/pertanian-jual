@extends('layouts.publik')

@section('title', 'Checkout')

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Satu langkah lagi</p>
        <h1>Checkout</h1>
        <p>Pesanan dari {{ $kelompok->nama }}</p>
    </header>
    <section class="page-panel">
        <form method="post" action="{{ route('checkout.store') }}">
            @csrf
            <label><span><input type="radio" name="metode_pengiriman" value="ekspedisi" checked> Ekspedisi</span></label>
            <label><span><input type="radio" name="metode_pengiriman" value="self_pickup"> Ambil sendiri</span></label>
            <label>Alamat kirim<textarea name="alamat_kirim">{{ old('alamat_kirim') }}</textarea></label>
            @if($kelompok->alamat_titik_kumpul)
                <p>Titik kumpul: {{ $kelompok->alamat_titik_kumpul }}</p>
            @endif
            <div class="order-summary">
                <p>Subtotal: <strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong></p>
                <p>Ongkir: <strong>Rp {{ number_format($kelompok->ongkir_manual, 0, ',', '.') }}</strong></p>
            </div>
            <button type="submit">Buat pesanan</button>
        </form>
    </section>
@endsection
