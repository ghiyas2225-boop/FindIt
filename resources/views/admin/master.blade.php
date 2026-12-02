@extends('layouts.app')

@php $editing = $editing ?? null; @endphp

@section('title', $title)
@section('heading', $title)
@section('subheading', $subtitle)

@section('content')
    <div class="master-grid">
        <form method="POST"
              action="{{ $editing ? route($base . '.update', $editing) : route($base . '.store') }}"
              class="panel master-form">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="panel-head">
                <div>
                    <h3>{{ $editing ? 'Edit' : 'Tambah' }} {{ $label }}</h3>
                    <p>{{ $editing ? 'Perbarui data ' . $label . ' yang dipilih.' : 'Tambahkan data ' . $label . ' baru.' }}</p>
                </div>
                <span class="chip-soft"><x-icon :name="$icon" :size="15" /></span>
            </div>

            <div class="field">
                <label for="name">Nama {{ $label }}</label>
                <input class="input" id="name" name="name" value="{{ old('name', $editing->name ?? '') }}" placeholder="Nama {{ $label }}" required>
            </div>

            <div class="field">
                <label for="description">Keterangan <span style="font-weight:400;color:var(--muted)">(opsional)</span></label>
                <input class="input" id="description" name="description" value="{{ old('description', $editing->description ?? '') }}" placeholder="Keterangan singkat">
            </div>

            <div class="actions">
                <button class="btn btn-primary" type="submit">
                    <x-icon :name="$editing ? 'check' : 'plus-circle'" :size="18" /> {{ $editing ? 'Simpan' : 'Tambah' }}
                </button>
                @if ($editing)
                    <a href="{{ route($base . '.index') }}" class="btn btn-light">Batal</a>
                @endif
            </div>
        </form>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h3>Daftar {{ $title }}</h3>
                    <p>{{ $items->count() }} data tersimpan</p>
                </div>
                <span class="chip-soft"><x-icon name="database" :size="15" /> Data master</span>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Keterangan</th>
                            <th>Laporan</th>
                            <th class="right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <span class="ic"><x-icon :name="$icon" :size="17" /></span>
                                        <strong>{{ $item->name }}</strong>
                                    </div>
                                </td>
                                <td class="muted">{{ $item->description ?: '—' }}</td>
                                <td><span class="pill">{{ $item->reports_count }} laporan</span></td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route($base . '.edit', $item) }}" class="icon-btn neutral" title="Edit"><x-icon name="edit" :size="17" /></a>
                                        <form method="POST" action="{{ route($base . '.destroy', $item) }}" onsubmit="return confirm('Hapus {{ $label }} “{{ $item->name }}”?')">
                                            @csrf @method('DELETE')
                                            <button class="icon-btn" type="submit" title="Hapus"><x-icon name="trash" :size="17" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="empty" style="padding:40px 12px">
                                        <x-icon name="inbox" :size="36" />
                                        <strong>Belum ada data</strong>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
