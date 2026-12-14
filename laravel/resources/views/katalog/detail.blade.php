@extends('layouts.publik')

@section('title', $produk->nama)

@section('content')
    @php($hargaPasar = $produk->hargaPasarTerbaru())
    <header class="page-heading">
        <p class="eyebrow">{{ $produk->komoditas->nama }} · {{ $produk->kelompokTani->wilayah }}</p>
        <h1>{{ $produk->nama }}</h1>
    </header>
    <article class="product-detail">
        <div>
            @if($produk->foto)
                <img src="{{ asset('storage/'.$produk->foto) }}" alt="{{ $produk->nama }}">
            @else
                <div class="detail-placeholder" aria-hidden="true">✿</div>
            @endif
            <h2>Spesifikasi panen</h2>
            <p>{{ $produk->spesifikasi_panen ?? 'Belum ada spesifikasi.' }}</p>
            <p>{{ $produk->deskripsi }}</p>
            <p><strong>Kelompok tani:</strong> {{ $produk->kelompokTani->nama }}</p>
            <p><strong>Titik kumpul:</strong> {{ $produk->kelompokTani->alamat_titik_kumpul }}</p>
        </div>
        <div>
            <section class="price-comparison">
                <p class="eyebrow">Perbandingan Harga</p>
                <p><span>Petani</span><br><strong>Rp {{ number_format($produk->harga_petani, 0, ',', '.') }}</strong>/{{ $produk->komoditas->satuan }}</p>
                @if($hargaPasar)
                    <p><span>Pasar</span><br><strong>Rp {{ number_format($hargaPasar->harga, 0, ',', '.') }}</strong>/{{ $produk->komoditas->satuan }}</p>
                    <p>Selisih: Rp {{ number_format($produk->selisih, 0, ',', '.') }}</p>
                    <p class="price-source">Sumber: {{ $hargaPasar->sumber }} · {{ $hargaPasar->wilayah }} · {{ $hargaPasar->tanggal->format('d/m/Y') }}</p>
                @else
                    <p>Data harga pasar belum tersedia</p>
                @endif
            </section>
            @auth
                <form method="post" action="{{ route('keranjang.store', $produk) }}">
                    @csrf
                    <label>Jumlah<input type="number" name="jumlah" min="1" max="{{ $produk->stok }}" value="1" required></label>
                    <button type="submit">Tambah ke keranjang</button>
                </form>
            @else
                <p><a class="button" href="{{ route('masuk') }}">Masuk untuk membeli</a></p>
            @endauth
        </div>
    </article>

    <section class="reviews">
        <header class="page-heading">
            <p class="eyebrow">Pengalaman pembeli</p>
            <h2>Ulasan Pembeli</h2>
        </header>
        @forelse($produk->ulasan as $ulasan)
            <article class="review-card">
                <strong>{{ $ulasan->pembeli->name }}</strong>
                <span class="review-rating">{{ $ulasan->rating }}/5</span>
                @if($ulasan->isi)<p>{{ $ulasan->isi }}</p>@endif
            </article>
        @empty
            <p class="empty-state">Belum ada ulasan untuk hasil panen ini.</p>
        @endforelse
    </section>
@endsection
