<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Pertanian Jual')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header>
        <nav>
            <a href="{{ route('beranda') }}"><strong>Pertanian Jual</strong></a>
            <div>
                <a href="{{ route('beranda') }}">Beranda</a>
                <a href="{{ route('katalog.index') }}">Katalog</a>
                @auth
                    <a href="{{ route('dukung.create') }}">Hubungi Kami</a>
                @endauth
                @auth
                    <a href="{{ route('petani.pengajuan') }}">Petani Mitra</a>
                    <form action="{{ route('keluar') }}" method="post" style="display:inline">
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
    <main>
        @if(session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        @yield('content')
    </main>
    <footer>
        <a href="{{ route('hukum.syarat') }}">Syarat &amp; Ketentuan</a>
        <a href="{{ route('hukum.privasi') }}">Kebijakan Privasi</a>
    </footer>
</body>
</html>
