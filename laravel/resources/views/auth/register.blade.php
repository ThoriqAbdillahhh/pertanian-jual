@extends('layouts.publik')

@section('title', 'Daftar')

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Belanja langsung dari petani</p>
        <h1>Daftar Pembeli</h1>
        <p>Buat akun untuk menyimpan keranjang dan melacak pesanan.</p>
    </header>
    <section class="page-panel">
        <form method="post" action="{{ route('daftar.store') }}">
            @csrf
            <label>Nama<input name="name" value="{{ old('name') }}" autocomplete="name" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
            <label>No. HP<input name="no_hp" value="{{ old('no_hp') }}" autocomplete="tel"></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="new-password" required></label>
            <label>Ulangi kata sandi<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <button type="submit">Daftar</button>
        </form>
        @foreach($errors->all() as $error)<p class="error-list">{{ $error }}</p>@endforeach
    </section>
@endsection
