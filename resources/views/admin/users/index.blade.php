@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('heading', 'Manajemen Pengguna')
@section('subheading', 'Kelola akun admin, guru, dan siswa beserta hak aksesnya.')

@section('content')
    <div class="master-grid">
        <form method="POST" action="{{ route('admin.users.store') }}" class="panel">
            @csrf
            <div class="panel-head">
                <div>
                    <h3>Tambah Pengguna</h3>
                    <p>Akun baru langsung dapat digunakan untuk masuk.</p>
                </div>
                <span class="chip-soft"><x-icon name="users" :size="15" /></span>
            </div>

            <div class="field">
                <label for="name">Nama lengkap</label>
                <input class="input" id="name" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="row-2">
                <div class="field">
                    <label for="nis_nip">NIS / NIP</label>
                    <input class="input" id="nis_nip" name="nis_nip" value="{{ old('nis_nip') }}">
                </div>
                <div class="field">
                    <label for="class_name">Kelas</label>
                    <input class="input" id="class_name" name="class_name" value="{{ old('class_name') }}" placeholder="mis. XI RPL 1">
                </div>
            </div>
            <div class="row-2">
                <div class="field">
                    <label for="role">Role</label>
                    <select class="input" id="role" name="role" required>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input class="input" type="password" id="password" name="password" placeholder="Min. 8 karakter" required>
                </div>
            </div>

            <button class="btn btn-primary btn-block" type="submit"><x-icon name="plus-circle" :size="18" /> Tambah Pengguna</button>
        </form>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h3>Daftar Pengguna</h3>
                    <p>{{ $users->total() }} akun terdaftar</p>
                </div>
                <span class="chip-soft"><x-icon name="shield-check" :size="15" /> Multi role</span>
            </div>

            <form method="GET" action="{{ route('admin.users.index') }}" class="filters filters-3" style="margin-bottom:16px">
                <div class="input-icon">
                    <x-icon name="search" :size="17" />
                    <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau email…">
                </div>
                <select class="input" name="role">
                    <option value="">Semua role</option>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary" type="submit"><x-icon name="filter" :size="17" /> Filter</button>
            </form>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>Kelas / NIS</th>
                            <th>Aktivitas</th>
                            <th class="right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <span class="avatar sm">{{ $user->initials }}</span>
                                        <div>
                                            <strong>{{ $user->name }}</strong>
                                            <small class="muted">{{ $user->email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="role-pill {{ $user->role }}">{{ $user->role_label }}</span></td>
                                <td>
                                    <small class="muted">{{ $user->class_name ?: '—' }}</small><br>
                                    <small class="muted">{{ $user->nis_nip ?: '—' }}</small>
                                </td>
                                <td><span class="pill">{{ $user->reports_count }} laporan</span> <span class="pill">{{ $user->claims_count }} klaim</span></td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="icon-btn neutral" title="Edit"><x-icon name="edit" :size="17" /></a>
                                        @if ($user->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus pengguna {{ $user->name }}?')">
                                                @csrf @method('DELETE')
                                                <button class="icon-btn" type="submit" title="Hapus"><x-icon name="trash" :size="17" /></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty"><x-icon name="users" :size="36" /><strong>Tidak ada pengguna</strong></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $users->links('vendor.pagination.findit') }}
        </div>
    </div>
@endsection
