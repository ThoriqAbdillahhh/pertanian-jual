@extends('layouts.publik')

@section('title', 'Keranjang')

@section('content')
    <h1>Keranjang</h1>
    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    @forelse($items as $item)
        <article>
            <h2>{{ $item->produk->nama }}</h2>
            <p>Jumlah: {{ $item->jumlah }}</p>
            <p>Subtotal: Rp {{ number_format($item->jumlah * $item->produk->harga_petani, 0, ',', '.') }}</p>
            <form method="post" action="{{ route('keranjang.destroy', $item) }}">
                @csrf @method('DELETE')
                <button type="submit">Hapus</button>
            </form>
        </article>
    @empty
        <p>Keranjang kosong.</p>
    @endforelse
    @if($items->isNotEmpty())<a href="{{ route('checkout.create') }}">Lanjut ke checkout</a>@endif
@endsection
