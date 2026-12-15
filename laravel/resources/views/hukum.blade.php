@extends('layouts.publik')

@section('title', $halaman?->judul ?? 'Halaman')

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Informasi PanenLangsung</p>
        <h1>{{ $halaman?->judul ?? 'Halaman belum tersedia' }}</h1>
    </header>

    <article class="page-panel legal-content">
        @if($halaman)
            {!! $halaman->isi !!}
        @else
            <p class="empty-state">Konten halaman ini sedang disiapkan. Silakan kembali lagi nanti.</p>
        @endif
    </article>
@endsection