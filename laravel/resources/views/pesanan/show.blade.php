@extends('layouts.publik')

@section('title', 'Pesanan '.$pesanan->kode)

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Rincian pesanan · {{ $pesanan->status }}</p>
        <h1>Pesanan {{ $pesanan->kode }}</h1>
    </header>

    <section class="page-panel">
        @if($errors->has('pembayaran'))
            <p role="alert" class="error-list">{{ $errors->first('pembayaran') }}</p>
        @endif

        <div class="order-summary">
            <p>Total: <strong>Rp {{ number_format($pesanan->total, 0, ',', '.') }}</strong></p>
        </div>

        @if($pesanan->status === 'menunggu_pembayaran')
            <form method="post" action="{{ route('pesanan.bayar', $pesanan) }}">
                @csrf
                <button type="submit">Lanjutkan pembayaran</button>
            </form>
        @endif

        @if($pesanan->status === 'dana_diteruskan')
            <p class="status-message">
                Dana diteruskan oleh {{ $pesanan->penerusDana->name }}
                pada {{ $pesanan->dana_diteruskan_pada->format('d/m/Y H:i') }}.
            </p>
        @endif

        @foreach($pesanan->item as $item)
            <article class="order-line">
                <h2>{{ $item->produk->nama }} <span>× {{ $item->jumlah }}</span></h2>

                @if(in_array($pesanan->status, ['diterima', 'dana_diteruskan'], true))
                    @if($item->ulasan)
                        <p class="status-message">Ulasan Anda: {{ $item->ulasan->rating }}/5 - {{ $item->ulasan->isi }}</p>
                    @else
                        <form method="post" action="{{ route('ulasan.store', $item) }}" class="form-grid">
                            @csrf
                            <label>Rating
                                <select name="rating" required>
                                    @for($rating = 1; $rating <= 5; $rating++)
                                        <option value="{{ $rating }}">{{ $rating }}</option>
                                    @endfor
                                </select>
                            </label>
                            <label>Ulasan
                                <textarea name="isi" maxlength="2000">{{ old('isi') }}</textarea>
                            </label>
                            <button type="submit">Kirim ulasan</button>
                        </form>
                    @endif
                @endif
            </article>
        @endforeach

        @if(auth()->user()->id === $pesanan->user_id && $pesanan->status === 'dikirim')
            <form method="post" action="{{ route('pesanan.terima', $pesanan) }}">
                @csrf
                <button type="submit">Terima barang</button>
            </form>
        @endif
    </section>
@endsection