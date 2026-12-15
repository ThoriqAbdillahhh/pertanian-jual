@extends('layouts.publik')

@section('title', 'Checkout')

@section('content')
<style>
  .checkout-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(280px, 0.85fr);
    gap: 1.5rem;
    align-items: start;
    margin-top: 1.25rem;
  }
  .checkout-panel {
    margin-block: 0;
    border: 1px solid var(--line);
    padding: clamp(1rem, 3vw, 1.5rem);
    background: var(--white);
    box-shadow: var(--shadow-sm);
  }
  .checkout-label {
    display: block;
    color: var(--green);
    font-family: var(--mono);
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 0.6rem;
  }
  .radio-cards {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
  }
  .radio-card {
    display: flex;
    align-items: flex-start;
    gap: 0.7rem;
    padding: 0.85rem 0.9rem;
    border: 1px solid var(--line);
    background: var(--paper);
    cursor: pointer;
    transition: border-color 120ms ease, background-color 120ms ease;
  }
  .radio-card:hover { border-color: var(--green); }
  .radio-card input[type='radio'] {
    width: 16px; height: 16px; margin-top: 3px; flex-shrink: 0;
    accent-color: var(--green);
  }
  .radio-card .radio-text { display: grid; gap: 0.2rem; color: var(--ink); font-size: 0.9rem; font-weight: 500; }
  .radio-card .radio-title { color: var(--green); font-weight: 700; font-size: 0.95rem; }
  .radio-card .radio-desc { color: var(--muted); font-size: 0.82rem; line-height: 1.45; }
  .radio-card:has(input:checked) {
    border-color: var(--green);
    background: var(--green-soft);
    box-shadow: inset 3px 0 0 var(--green);
  }
  .checkout-field { display: grid; gap: 0.4rem; }
  .checkout-field textarea { min-height: 120px; }
  .pickup-note {
    display: flex; gap: 0.7rem; padding: 0.8rem 0.9rem;
    background: var(--green-soft); border-left: 3px solid var(--green);
    color: var(--green); font-size: 0.88rem; line-height: 1.5; margin-top: 0.9rem;
  }
  .pickup-note strong {
    display: block; font-family: var(--mono); font-size: 0.72rem;
    letter-spacing: 0.08em; text-transform: uppercase; margin-bottom: 0.15rem;
  }
  .field-error { color: var(--red); font-size: 0.82rem; font-weight: 600; margin-top: 0.35rem; }
  .checkout-summary { position: sticky; top: 1rem; }
  .checkout-summary h2 { margin: 0 0 0.9rem; font-size: 1.3rem; color: var(--green); }
  .summary-row {
    display: flex; justify-content: space-between; gap: 1rem;
    padding: 0.55rem 0; border-bottom: 1px dashed var(--line); font-size: 0.92rem;
  }
  .summary-row span:first-child { color: var(--muted); }
  .summary-row strong { color: var(--ink); font-family: var(--mono); font-size: 0.9rem; white-space: nowrap; }
  .summary-total {
    display: flex; justify-content: space-between; align-items: baseline;
    gap: 1rem; margin-top: 0.85rem; padding-top: 0.85rem; border-top: 2px solid var(--ink);
  }
  .summary-total span {
    color: var(--green); font-family: var(--mono); font-size: 0.75rem;
    font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase;
  }
  .summary-total strong {
    color: var(--green); font-family: var(--serif);
    font-size: 1.7rem; line-height: 1; white-space: nowrap;
  }
  .checkout-submit { width: 100%; margin-top: 1rem; min-height: 46px; }
  .back-link {
    display: inline-block; margin-top: 0.75rem; color: var(--muted);
    font-family: var(--mono); font-size: 0.78rem; letter-spacing: 0.04em;
  }
  .back-link:hover { color: var(--green); }
  @media (max-width: 860px) {
    .checkout-layout { grid-template-columns: 1fr; }
    .checkout-summary { position: static; }
  }
  @media (max-width: 560px) {
    .radio-cards { grid-template-columns: 1fr; }
  }
</style>

<header class="page-heading">
    <p class="eyebrow">Satu langkah lagi</p>
    <h1>Checkout</h1>
    <p>Pesanan dari <strong>{{ $kelompok->nama }}</strong></p>
</header>

<form method="post" action="{{ route('checkout.store') }}">
    @csrf
    <div class="checkout-layout">

        <section class="checkout-panel">
            <div class="checkout-field" style="margin-bottom: 1.1rem;">
                <span class="checkout-label">Metode pengiriman</span>
                <div class="radio-cards">
                    <label class="radio-card">
                        <input type="radio" name="metode_pengiriman" value="ekspedisi"
                            @checked(old('metode_pengiriman', 'ekspedisi') === 'ekspedisi')>
                        <span class="radio-text">
                            <span class="radio-title">Ekspedisi</span>
                            <span class="radio-desc">Dikirim ke alamat tujuan lewat kurir lokal.</span>
                        </span>
                    </label>
                    <label class="radio-card">
                        <input type="radio" name="metode_pengiriman" value="self_pickup"
                            @checked(old('metode_pengiriman') === 'self_pickup')>
                        <span class="radio-text">
                            <span class="radio-title">Ambil sendiri</span>
                            <span class="radio-desc">Ambil langsung di titik kumpul kelompok tani.</span>
                        </span>
                    </label>
                </div>
                @error('metode_pengiriman')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="checkout-field">
                <label for="alamat_kirim" class="checkout-label">Alamat kirim</label>
                <textarea id="alamat_kirim" name="alamat_kirim"
                    placeholder="Tulis alamat lengkap: jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, kode pos..."
                >{{ old('alamat_kirim') }}</textarea>
                @error('alamat_kirim')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            @if($kelompok->alamat_titik_kumpul)
                <div class="pickup-note">
                    <div>
                        <strong>Titik kumpul</strong>
                        {{ $kelompok->alamat_titik_kumpul }}
                    </div>
                </div>
            @endif
        </section>

        <aside class="checkout-panel checkout-summary">
            <h2>Ringkasan Pesanan</h2>

            <div class="summary-row">
                <span>Subtotal</span>
                <strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong>
            </div>
            <div class="summary-row">
                <span>Ongkir</span>
                <strong>Rp {{ number_format($kelompok->ongkir_manual, 0, ',', '.') }}</strong>
            </div>

            <div class="summary-total">
                <span>Total</span>
                <strong>Rp {{ number_format($subtotal + $kelompok->ongkir_manual, 0, ',', '.') }}</strong>
            </div>

            <button type="submit" class="checkout-submit">Buat pesanan</button>
            <a href="{{ route('keranjang.index') }}" class="back-link">&larr; Kembali ke keranjang</a>
        </aside>

    </div>
</form>
@endsection