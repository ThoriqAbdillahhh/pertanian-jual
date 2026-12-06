@extends('layouts.publik')

@section('title', 'Masuk')

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Selamat datang kembali</p>
        <h1>Masuk</h1>
        <p>Masuk untuk melanjutkan belanja hasil panen lokal.</p>
    </header>
    <section class="page-panel">
        <form method="post" action="{{ route('masuk.store') }}">
            @csrf
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
            <button type="submit">Masuk</button>
        </form>
        @foreach($errors->all() as $error)<p class="error-list">{{ $error }}</p>@endforeach
    </section>
@endsection
