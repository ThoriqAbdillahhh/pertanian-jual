@extends('layouts.publik')

@section('title', $halaman?->judul ?? 'Halaman')

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Informasi PanenLangsung</p>
        <h1>{{ $halaman?->judul ?? 'Halaman belum tersedia' }}</h1>
    </header>
    <article class="page-panel legal-content">
        @if($halaman)
            <div>{!! $halaman->isi !!}</div>
        @else
            <p>Konten halaman ini sedang disiapkan.</p>
        @endif
    </article>
@endsection
