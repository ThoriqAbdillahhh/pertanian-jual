@extends('layouts.publik')

@section('title', 'Pesanan '.$pesanan->kode)

@section('content')
    <h1>Pesanan {{ $pesanan->kode }}</h1>
    <p>Status: {{ $pesanan->status }}</p>
    <p>Total: Rp {{ number_format($pesanan->total, 0, ',', '.') }}</p>
    @foreach($pesanan->item as $item)
        <p>{{ $item->produk->nama }} x {{ $item->jumlah }}</p>
    @endforeach

    @if(auth()->user()->id === $pesanan->user_id && $pesanan->status === 'dikirim')
        <form method="post" action="{{ route('pesanan.terima', $pesanan) }}">
            @csrf
            <button type="submit">Terima barang</button>
        </form>
    @endif
@endsection
