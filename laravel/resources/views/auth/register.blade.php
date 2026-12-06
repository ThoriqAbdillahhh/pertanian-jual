@extends('layouts.publik')

@section('title', 'Daftar')

@section('content')
    <h1>Daftar Pembeli</h1>
    <form method="post" action="{{ route('daftar.store') }}">
        @csrf
        <label>Nama<input name="name" value="{{ old('name') }}" required></label>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
        <label>No. HP<input name="no_hp" value="{{ old('no_hp') }}"></label>
        <label>Kata sandi<input type="password" name="password" required></label>
        <label>Ulangi kata sandi<input type="password" name="password_confirmation" required></label>
        <button type="submit">Daftar</button>
    </form>
    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
@endsection
