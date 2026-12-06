@extends('layouts.publik')

@section('title', $halaman?->judul ?? 'Halaman')

@section('content')
    @if($halaman)
        <h1>{{ $halaman->judul }}</h1>
        <div>{!! $halaman->isi !!}</div>
    @else
        <h1>Halaman belum tersedia</h1>
    @endif
@endsection
