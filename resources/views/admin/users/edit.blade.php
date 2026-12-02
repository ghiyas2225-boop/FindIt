@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('heading', 'Edit Pengguna')
@section('subheading', 'Perbarui data akun dan hak akses pengguna.')

@section('content')
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="panel form-card">
        @csrf
        @method('PUT')

        <div class="panel-head">
            <div>
                <h3>{{ $user->name }}</h3>
                <p>Bergabung {{ $user->created_at->translatedFormat('d F Y') }}</p>
            </div>
            <span class="role-pill {{ $user->role }}">{{ $user->role_label }}</span>
        </div>

        <div class="row-2">
            <div class="field">
                <label for="name">Nama lengkap</label>
                <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label for="nis_nip">NIS / NIP</label>
                <input class="input" id="nis_nip" name="nis_nip" value="{{ old('nis_nip', $user->nis_nip) }}">
            </div>
            <div class="field">
                <label for="class_name">Kelas</label>
                <input class="input" id="class_name" name="class_name" value="{{ old('class_name', $user->class_name) }}">
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label for="role">Role</label>
                <select class="input" id="role" name="role" required>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="password">Password baru <span style="font-weight:400;color:var(--muted)">(opsional)</span></label>
                <input class="input" type="password" id="password" name="password" placeholder="Biarkan kosong bila tidak diubah">
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit"><x-icon name="check" :size="18" /> Simpan Perubahan</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-light">Kembali</a>
        </div>
    </form>
@endsection
