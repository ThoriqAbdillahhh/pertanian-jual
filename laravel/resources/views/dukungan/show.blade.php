@extends('layouts.publik')

@section('title', 'Tiket '.$tiket->subjek)

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Tiket dukungan · {{ $tiket->status }}</p>
        <h1>{{ $tiket->subjek }}</h1>
    </header>

    @forelse($tiket->balasan as $balasan)
        <article class="ticket-reply">
            <p>
                <strong>{{ $balasan->user->name }}</strong>
                <span class="reply-date">{{ $balasan->created_at->format('d/m/Y H:i') }}</span>
            </p>
            <p>{{ $balasan->isi }}</p>
        </article>
    @empty
        <p class="empty-state">Belum ada balasan untuk tiket ini.</p>
    @endforelse

    <section class="page-panel">
        <form method="post" action="{{ route('dukung.reply', $tiket) }}" class="form-grid">
            @csrf
            <label>Balasan
                <textarea name="isi" required maxlength="5000"></textarea>
            </label>
            <div class="form-actions">
                <button type="submit">Kirim balasan</button>
            </div>
        </form>
    </section>
@endsection