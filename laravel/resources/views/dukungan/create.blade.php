@extends('layouts.publik')

@section('title', 'Hubungi Kami')

@section('content')
    <h1>Hubungi Kami</h1>
    <p>Tiket dibuka 24 jam dan dijawab pada jam kerja.</p>
    @if($jawabanFaq)
        <p><strong>Jawaban FAQ:</strong> {{ $jawabanFaq->jawaban }}</p>
    @endif
    <form method="get">
        <label>Periksa subjek FAQ<input name="subjek" value="{{ request('subjek') }}"></label>
        <button type="submit">Cari jawaban</button>
    </form>
    <form method="post" action="{{ route('dukung.store') }}">
        @csrf
        <label>Kategori<input name="kategori" value="{{ old('kategori') }}" required></label>
        <label>Subjek<input name="subjek" value="{{ old('subjek') }}" required></label>
        <button type="submit">Buka tiket</button>
    </form>
@endsection
