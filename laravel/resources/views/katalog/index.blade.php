@extends('layouts.publik')

@section('title', 'Papan Harga')

@section('content')
    <section class="hero" aria-labelledby="catalog-hero-title">
        <div class="hero-copy">
            <p class="eyebrow">Dari lahan petani lokal</p>
            <h1 id="catalog-hero-title">Pasar <em>Panen.</em></h1>
            <p>Dari kelompok tani ke meja makan. Lihat selisih harga sebelum belanja.</p>
        </div>
        <svg class="hero-art" viewBox="0 0 430 170" role="img" aria-label="Ilustrasi matahari dan sawah">
            <circle cx="325" cy="57" r="38" fill="#dca642"/>
            <path d="M0 105c55-43 102-39 155-16 46 20 68 18 105-2 53-29 102-20 170 4v79H0z" fill="#aebd89"/>
            <path d="M0 124c57-23 96-26 151-5 48 18 83 21 130 0 55-25 98-21 149-4v55H0z" fill="#638268"/>
            <path d="M0 139c47-12 94-16 146 1 43 14 92 20 137 2 50-20 95-25 147-10v38H0z" fill="#31563f"/>
            <path d="M0 151c65-12 111-5 155 9m-155 2c66-11 110-4 143 8m287-20c-56-6-101 2-152 18m152-5c-59-5-102 5-134 15" fill="none" stroke="#f1e7c7" stroke-width="2"/>
            <path d="M129 91h34v22h-34z" fill="#f3ead7"/>
            <path d="m125 92 21-16 22 16z" fill="#a64d37"/>
            <rect x="142" y="100" width="9" height="13" fill="#6c3e2d"/>
            <path d="M47 75q8-11 17 0m-14-10q6-8 12 0m210 4q8-11 17 0m-14-10q6-8 12 0" fill="none" stroke="#496750" stroke-width="2"/>
        </svg>
    </section>

    <section class="catalog-layout" aria-labelledby="catalog-heading">
        <div>
            <div class="catalog-heading">
                <h2 id="catalog-heading">Papan Harga</h2>
                <form class="catalog-search" method="get" action="{{ route('katalog.index') }}">
                    @if(request('komoditas'))
                        <input type="hidden" name="komoditas" value="{{ request('komoditas') }}">
                    @endif
                    @if(request('wilayah'))
                        <input type="hidden" name="wilayah" value="{{ request('wilayah') }}">
                    @endif
                    <span aria-hidden="true">⌕</span>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari hasil panen..." aria-label="Cari hasil panen">
                </form>
            </div>

            <nav class="category-tabs" aria-label="Filter komoditas">
                <a class="{{ request('komoditas') ? '' : 'active' }}"
                   href="{{ route('katalog.index', request()->except(['page', 'komoditas'])) }}">Semua Produk</a>
                @foreach($komoditas as $kategori)
                    <a class="{{ (string) request('komoditas') === (string) $kategori->id ? 'active' : '' }}"
                       href="{{ route('katalog.index', array_merge(request()->except('page'), ['komoditas' => $kategori->id])) }}">
                        {{ $kategori->nama }}
                    </a>
                @endforeach
            </nav>

            <div class="catalog-meta">
                <span>Harga pasar menampilkan sumber dan tanggal data</span>
                <span>{{ $produk->total() }} produk</span>
            </div>

            <div class="product-list">
                @forelse($produk as $item)
                    @php($hargaPasar = $item->hargaPasarTerbaru())
                    <article class="product-row">
                        <div class="product-summary">
                            <a href="{{ route('katalog.show', $item) }}" aria-label="Lihat {{ $item->nama }}">
                                @if($item->foto)
                                    <img src="{{ asset('storage/'.$item->foto) }}" alt="{{ $item->nama }}">
                                @else
                                    <span class="product-thumb" aria-hidden="true">✿</span>
                                @endif
                            </a>
                            <div>
                                <h3><a href="{{ route('katalog.show', $item) }}">{{ $item->nama }}</a></h3>
                                <p>{{ $item->kelompokTani->nama }} · {{ $item->kelompokTani->wilayah }}</p>
                            </div>
                        </div>
                        <div class="product-price">
                            <span class="price-label">Petani</span>
                            <span class="price-value">Rp{{ number_format($item->harga_petani, 0, ',', '.') }}</span>
                            @if($hargaPasar && $item->persen !== null)
                                <span class="saving">{{ $item->persen >= 0 ? 'Hemat' : 'Lebih mahal' }} {{ abs((int) $item->persen) }}%</span>
                            @endif
                        </div>
                        <div class="product-price">
                            <span class="price-label">Pasar</span>
                            @if($hargaPasar)
                                <span class="price-value">Rp{{ number_format($hargaPasar->harga, 0, ',', '.') }}</span>
                                <span class="price-label">{{ $hargaPasar->sumber }} · {{ $hargaPasar->wilayah }} · {{ $hargaPasar->tanggal->format('d/m/Y') }}</span>
                            @else
                                <span class="price-label">Belum tersedia</span>
                            @endif
                        </div>
                        @auth
                            <form method="post" action="{{ route('keranjang.store', $item) }}">
                                @csrf
                                <input type="hidden" name="jumlah" value="1">
                                <button class="add-cart" type="submit" aria-label="Tambah {{ $item->nama }} ke keranjang">+</button>
                            </form>
                        @else
                            <a class="add-cart button" href="{{ route('masuk') }}" aria-label="Masuk untuk membeli {{ $item->nama }}">+</a>
                        @endauth
                    </article>
                @empty
                    <p class="empty-state">Belum ada hasil panen yang cocok. Coba ubah pencarian atau pilih komoditas lain.</p>
                @endforelse
            </div>

            {{ $produk->links() }}
        </div>

        <aside class="garden-note">
            <span class="note-label">♧ Catatan Kebun</span>
            <svg class="garden-art" viewBox="0 0 400 190" role="img" aria-label="Ilustrasi kebun di perbukitan">
                <rect width="400" height="190" fill="#d6ddc9"/>
                <circle cx="317" cy="47" r="27" fill="#dbad5a"/>
                <path d="M0 109 88 39l73 69 70-61 91 61 78-49v131H0z" fill="#8b9b75"/>
                <path d="M0 128c54-32 106-39 162-13 57 27 104 26 151 0 37-21 61-19 87-10v85H0z" fill="#496d53"/>
                <path d="M0 160c74-27 116-21 174 2 57 22 117 21 226-15v43H0z" fill="#294631"/>
                <path d="M35 190q24-62 45 0m-6 0q25-77 49 0m146 0q20-68 42 0m-7 0q23-80 46 0" fill="none" stroke="#c7d09e" stroke-width="4"/>
                <path d="M105 102h45v40h-45z" fill="#e9ddc7"/>
                <path d="m99 103 29-24 29 24z" fill="#a84f38"/>
                <rect x="124" y="117" width="12" height="25" fill="#704431"/>
            </svg>
            <h3>Kenali asal panenmu.</h3>
            <p>Nama kelompok tani dan lokasi panen tercantum di setiap baris, tepat di samping perbandingan harga.</p>
        </aside>
    </section>
@endsection
