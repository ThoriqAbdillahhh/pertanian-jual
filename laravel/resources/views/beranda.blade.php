@extends('layouts.publik')

@section('title', 'PanenLangsung · Pasar Panen')

@section('content')
    <section class="hero hero-home" aria-labelledby="home-hero-title">
        <div class="hero-copy">
            <p class="eyebrow">Dari lahan petani lokal</p>
            <h1 id="home-hero-title">Pasar <em>Panen.</em></h1>
            <p>Dari kelompok tani ke meja makan. Lihat selisih harga sebelum belanja.</p>
            <div class="home-actions">
                <a class="button" href="{{ route('katalog.index') }}">Jelajahi papan harga</a>
                <a class="button button-secondary" href="{{ route('petani.pengajuan') }}">Jadi petani mitra</a>
            </div>
        </div>
        <svg class="hero-art" viewBox="0 0 430 220" role="img" aria-label="Ilustrasi matahari terbit di sawah">
            <circle cx="325" cy="58" r="41" fill="#dca642"/>
            <path d="M0 121c58-46 106-39 159-17 45 19 70 18 105-4 55-32 103-22 166 4v116H0z" fill="#b9c597"/>
            <path d="M0 147c55-24 103-31 160-9 51 20 85 23 133 1 54-25 91-25 137-9v90H0z" fill="#718d68"/>
            <path d="M0 169c55-13 107-20 162 0 54 19 83 24 133 4 48-20 91-25 135-13v60H0z" fill="#3c6348"/>
            <path d="M0 186c61-10 112-3 160 13m-160 7c66-12 116-4 145 14m285-38c-59-5-104 7-153 25m153-10c-57-1-101 10-131 22" fill="none" stroke="#eee5c9" stroke-width="2"/>
            <path d="M117 111h40v28h-40z" fill="#f3ead7"/>
            <path d="m112 112 25-19 25 19z" fill="#a64d37"/>
            <rect x="134" y="122" width="10" height="17" fill="#6c3e2d"/>
            <path d="M44 76q8-11 17 0m-14-10q6-8 12 0m215 6q8-11 17 0m-14-10q6-8 12 0" fill="none" stroke="#496750" stroke-width="2"/>
        </svg>
    </section>

    <section class="home-points" id="tentang" aria-label="Tentang PanenLangsung">
        <div class="home-point">
            <strong>Harga yang terbuka</strong>
            <span>Bandingkan harga petani dengan harga pasar sebelum memilih.</span>
        </div>
        <div class="home-point">
            <strong>Asal yang jelas</strong>
            <span>Kenali kelompok tani dan wilayah tempat hasil panen berasal.</span>
        </div>
        <div class="home-point">
            <strong>Panen lokal</strong>
            <span>Belanja langsung dari kelompok tani yang telah terverifikasi.</span>
        </div>
    </section>
@endsection
