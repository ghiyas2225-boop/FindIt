@extends('layouts.guest')
@section('title', 'Daftar')

@section('content')
    <h2>Buat akun baru</h2>
    <p class="sub">Gabung dan bantu sesama menemukan barangnya.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="field">
            <label for="name">Nama lengkap</label>
            <div class="input-icon">
                <x-icon name="user" :size="18" />
                <input class="input" id="name" name="name" value="{{ old('name') }}" placeholder="Nama kamu" required autofocus>
            </div>
            @error('name')<span class="error-text">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="email">Email</label>
            <div class="input-icon">
                <x-icon name="mail" :size="18" />
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required>
            </div>
            @error('email')<span class="error-text">{{ $message }}</span>@enderror
        </div>

        <div class="row-2">
            <div class="field">
                <label for="role">Daftar sebagai</label>
                <select class="input" id="role" name="role" required>
                    <option value="siswa" @selected(old('role', 'siswa') === 'siswa')>Siswa</option>
                    <option value="guru" @selected(old('role') === 'guru')>Guru</option>
                </select>
                @error('role')<span class="error-text">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="class_name">Kelas <span style="font-weight:400;color:var(--muted)">(opsional)</span></label>
                <input class="input" id="class_name" name="class_name" value="{{ old('class_name') }}" placeholder="mis. XI RPL 1">
            </div>
        </div>

        <div class="field">
            <label for="nis_nip">NIS / NIP <span style="font-weight:400;color:var(--muted)">(opsional)</span></label>
            <input class="input" id="nis_nip" name="nis_nip" value="{{ old('nis_nip') }}" placeholder="Nomor induk siswa / pegawai">
            @error('nis_nip')<span class="error-text">{{ $message }}</span>@enderror
        </div>

        <div class="row-2">
            <div class="field">
                <label for="password">Password</label>
                <input class="input" type="password" id="password" name="password" placeholder="Min. 8 karakter" required>
                @error('password')<span class="error-text">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi password</label>
                <input class="input" type="password" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password" required>
            </div>
        </div>

        <button class="btn btn-primary btn-block" type="submit">Daftar <x-icon name="arrow-right" :size="18" /></button>
    </form>

    <p class="alt">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
