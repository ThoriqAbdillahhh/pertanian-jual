@extends('layouts.publik')

@section('title', 'Hubungi Kami')

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Kami siap membantu</p>
        <h1>Hubungi Kami</h1>
        <p>Tiket dibuka 24 jam dan dijawab pada jam kerja.</p>
    </header>

    <section class="page-panel">
        @if($jawabanFaq)
            <div class="status-message">
                <strong>Jawaban FAQ:</strong> {{ $jawabanFaq->jawaban }}
            </div>
        @endif

        <form method="get" class="form-grid">
            <label>Periksa subjek FAQ
                <input name="subjek" value="{{ request('subjek') }}">
            </label>
            <div class="form-actions">
                <button type="submit">Cari jawaban</button>
            </div>
        </form>

        <hr class="divider">

        <form method="post" action="{{ route('dukung.store') }}" class="form-grid">
            @csrf
            <label>Kategori
                <input name="kategori" value="{{ old('kategori') }}" required>
            </label>
            <label>Subjek
                <input name="subjek" value="{{ old('subjek') }}" required>
            </label>
            <div class="form-actions">
                <button type="submit">Buka tiket</button>
            </div>
        </form>
    </section>

    <h2 class="section-title">Tiket Saya</h2>

    @forelse($tiketSaya as $tiket)
        <article class="cart-item">
            <a href="{{ route('dukung.show', $tiket) }}"><strong>{{ $tiket->subjek }}</strong></a>
            <span class="ticket-status">{{ $tiket->status }}</span>
        </article>
    @empty
        <p class="empty-state">Belum ada tiket dukungan.</p>
    @endforelse
@endsection