<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5eedf">
    <title>@yield('title', 'PanenLangsung')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="site-header">
        <nav class="site-nav" aria-label="Navigasi utama">
            <a class="brand" href="{{ route('beranda') }}">
                <svg class="brand-mark" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M19.5 4.5C10 4 5 8.5 5 15c0 2.5 1.8 4 4.2 4 6.4 0 10.1-7.4 10.3-14.5Z" fill="none" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M3.5 21c3-5.3 6.6-8.8 12-12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                <span>PanenLangsung</span>
            </a>
            <div class="site-links">
                <a href="{{ route('katalog.index') }}">Papan Harga</a>
                <a href="{{ route('beranda') }}#tentang">Tentang</a>
                @auth
                    <a href="{{ route('dukung.create') }}">Bantuan</a>
                    <a class="nav-cart" href="{{ route('keranjang.index') }}">Keranjang</a>
                    <form action="{{ route('keluar') }}" method="post">
                        @csrf
                        <button type="submit">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('masuk') }}">Masuk</a>
                    <a href="{{ route('daftar') }}">Daftar</a>
                @endauth
            </div>
        </nav>
    </header>
    <main class="site-content">
        <div class="bulletin">
            <span>Buletin Panen / 01</span>
            <span>{{ now()->locale('id')->translatedFormat('j F Y') }}</span>
        </div>
        @if(session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">
        <span>PanenLangsung</span>
        <span aria-hidden="true">·</span>
        <a href="{{ route('hukum.syarat') }}">Syarat &amp; Ketentuan</a>
        <span aria-hidden="true">·</span>
        <a href="{{ route('hukum.privasi') }}">Kebijakan Privasi</a>
    </footer>
</body>
</html>
