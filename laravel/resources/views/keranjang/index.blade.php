@extends('layouts.publik')

@section('title', 'Keranjang')

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Hasil panen pilihanmu</p>
        <h1>Keranjang</h1>
        <p>Periksa jumlah dan total belanja sebelum melanjutkan.</p>
    </header>
    @foreach($errors->all() as $error)<p class="error-list">{{ $error }}</p>@endforeach
    @forelse($items as $item)
        <article class="cart-item">
            <h2><a href="{{ route('katalog.show', $item->produk) }}">{{ $item->produk->nama }}</a></h2>
            <p>{{ $item->produk->kelompokTani->nama }} · {{ $item->produk->kelompokTani->wilayah }}</p>
            <p>Jumlah: {{ $item->jumlah }}</p>
            <p>Subtotal: Rp {{ number_format($item->jumlah * $item->produk->harga_petani, 0, ',', '.') }}</p>
            <form method="post" action="{{ route('keranjang.destroy', $item) }}">
                @csrf @method('DELETE')
                <button type="submit">Hapus</button>
            </form>
        </article>
    @empty
        <section class="page-panel empty-state">
            <h2>Keranjang masih kosong</h2>
            <p>Temukan hasil panen lokal di papan harga.</p>
            <a class="button" href="{{ route('katalog.index') }}">Lihat papan harga</a>
        </section>
    @endforelse
    @if($items->isNotEmpty())
        <div class="form-actions"><a class="button" href="{{ route('checkout.create') }}">Lanjut ke checkout</a></div>
    @endif
@endsection
