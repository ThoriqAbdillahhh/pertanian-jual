@extends('layouts.publik')

@section('title', 'Katalog Produk')

@section('content')
    <h1>Katalog Produk</h1>
    <form method="get">
        <label>Komoditas
            <select name="komoditas">
                <option value="">Semua</option>
                @foreach($komoditas as $item)
                    <option value="{{ $item->id }}" @selected(request('komoditas') == $item->id)>{{ $item->nama }}</option>
                @endforeach
            </select>
        </label>
        <label>Wilayah<input name="wilayah" value="{{ request('wilayah') }}"></label>
        <label>Cari<input name="q" value="{{ request('q') }}"></label>
        <button type="submit">Tampilkan</button>
    </form>

    @forelse($produk as $item)
        <article>
            @if($item->foto)<img src="{{ asset('storage/'.$item->foto) }}" alt="{{ $item->nama }}">@endif
            <h2><a href="{{ route('katalog.show', $item) }}">{{ $item->nama }}</a></h2>
            <p>{{ $item->kelompokTani->nama }} - {{ $item->kelompokTani->wilayah }}</p>
            <p>Harga petani: Rp {{ number_format($item->harga_petani, 0, ',', '.') }}/{{ $item->komoditas->satuan }}</p>
            @if($item->hargaPasarTerbaru())
                <p>Harga pasar: Rp {{ number_format($item->hargaPasarTerbaru()->harga, 0, ',', '.') }}</p>
                <p><strong>{{ $item->persen >= 0 ? 'Lebih hemat '.abs((int) $item->persen).'%' : 'Lebih mahal '.abs((int) $item->persen).'%' }}</strong></p>
            @else
                <p>Data harga pasar belum tersedia</p>
            @endif
        </article>
    @empty
        <p>Tidak ada produk ditemukan.</p>
    @endforelse

    {{ $produk->links() }}
@endsection
