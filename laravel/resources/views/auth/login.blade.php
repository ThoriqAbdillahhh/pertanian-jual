@extends('layouts.publik')

@section('title', 'Masuk')

@section('content')
    <h1>Masuk</h1>
    <form method="post" action="{{ route('masuk.store') }}">
        @csrf
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
        <label>Kata sandi<input type="password" name="password" required></label>
        <button type="submit">Masuk</button>
    </form>
    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
@endsection
