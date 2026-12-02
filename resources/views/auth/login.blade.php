@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
    <h2>Selamat datang kembali</h2>
    <p class="sub">Masuk untuk melihat dan membuat laporan.</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <div class="input-icon">
                <x-icon name="mail" :size="18" />
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
            </div>
            @error('email')<span class="error-text">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <div class="input-icon">
                <x-icon name="lock" :size="18" />
                <input class="input" type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
        </div>

        <label class="check"><input type="checkbox" name="remember"> Ingat saya</label>

        <button class="btn btn-primary btn-block" type="submit">Masuk <x-icon name="arrow-right" :size="18" /></button>
    </form>

    <p class="alt">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
@endsection
