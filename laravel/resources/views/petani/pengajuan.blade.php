@extends('layouts.publik')

@section('title', 'Pengajuan Petani Mitra')

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Bermitra bersama kami</p>
        <h1>Pengajuan Petani Mitra</h1>
        <p>Lengkapi informasi kelompok tani agar tim kami dapat memverifikasi pengajuan.</p>
    </header>

    <section class="page-panel">
        @if($pengajuan)
            <div class="status-message">
                Status: <strong>{{ ucfirst($pengajuan->status_verifikasi) }}</strong>
                @if($pengajuan->catatan_admin)
                    <span class="reply-date">Catatan admin: {{ $pengajuan->catatan_admin }}</span>
                @endif
            </div>
        @endif

        <form method="post" action="{{ route('petani.pengajuan.store') }}" enctype="multipart/form-data" class="form-grid">
            @csrf
            <label>Nama kelompok tani
                <input name="nama" value="{{ old('nama', $pengajuan->nama ?? '') }}" required>
            </label>
            <label>Wilayah
                <input name="wilayah" value="{{ old('wilayah', $pengajuan->wilayah ?? '') }}" required>
            </label>
            <label>Alamat titik kumpul
                <textarea name="alamat_titik_kumpul" required>{{ old('alamat_titik_kumpul', $pengajuan->alamat_titik_kumpul ?? '') }}</textarea>
            </label>
            <label>Dokumen verifikasi (PDF/JPG/PNG, maks. 5 MB)
                <input type="file" name="dokumen_verifikasi" accept=".pdf,.jpg,.jpeg,.png" required>
            </label>
            <div class="form-actions">
                <button type="submit">Kirim pengajuan</button>
            </div>
        </form>

        @foreach($errors->all() as $error)
            <p class="error-list">{{ $error }}</p>
        @endforeach
    </section>
@endsection