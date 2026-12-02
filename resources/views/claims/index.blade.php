@extends('layouts.app')

@section('title', 'Klaim Barang')
@section('heading', 'Klaim Barang')
@section('subheading', 'Tinjau permintaan klaim dari pengguna yang merasa kehilangan barang.')

@section('content')
    <div class="tabs">
        <a class="tab {{ ! request('status') ? 'on' : '' }}" href="{{ route('admin.claims.index') }}">Semua</a>
        <a class="tab {{ request('status') === 'pending' ? 'on' : '' }}" href="{{ route('admin.claims.index', ['status' => 'pending']) }}">Menunggu</a>
        <a class="tab {{ request('status') === 'approved' ? 'on' : '' }}" href="{{ route('admin.claims.index', ['status' => 'approved']) }}">Disetujui</a>
        <a class="tab {{ request('status') === 'completed' ? 'on' : '' }}" href="{{ route('admin.claims.index', ['status' => 'completed']) }}">Selesai</a>
        <a class="tab {{ request('status') === 'rejected' ? 'on' : '' }}" href="{{ route('admin.claims.index', ['status' => 'rejected']) }}">Ditolak</a>
    </div>

    <form method="GET" action="{{ route('admin.claims.index') }}" class="filters filters-2">
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <div class="input-icon">
            <x-icon name="search" :size="18" />
            <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama barang atau pengklaim…">
        </div>
        <button class="btn btn-primary" type="submit"><x-icon name="search" :size="18" /> Cari</button>
    </form>

    <div class="claim-grid">
        @forelse ($claims as $claim)
            <div class="panel claim-card">
                <div class="claim-card-top">
                    <span class="avatar sm">{{ $claim->user->initials }}</span>
                    <div>
                        <strong>{{ $claim->user->name }}</strong>
                        <small>{{ $claim->user->role_label }} · {{ $claim->created_at->diffForHumans() }}</small>
                    </div>
                    <span class="badge {{ $claim->status === 'completed' ? 'approved' : $claim->status }}">{{ $claim->status_label }}</span>
                </div>

                <a href="{{ route('reports.show', $claim->report) }}" class="claim-report">
                    <span class="cell-thumb">
                        @if ($claim->report->photo_url)
                            <img src="{{ $claim->report->photo_url }}" alt="">
                        @else
                            <x-icon name="image" :size="18" />
                        @endif
                    </span>
                    <div>
                        <strong>{{ $claim->report->title }}</strong>
                        <small>{{ $claim->report->type_label }} · {{ $claim->report->location?->name ?? '—' }}</small>
                    </div>
                </a>

                <p class="claim-message">“{{ $claim->message }}”</p>
                @if ($claim->admin_note)
                    <small class="claim-note">Catatan admin: {{ $claim->admin_note }}</small>
                @endif

                <div class="claim-card-actions">
                    @if ($claim->status === 'pending')
                        <form method="POST" action="{{ route('admin.claims.approve', $claim) }}" onsubmit="return confirm('Setujui klaim ini? Laporan akan ditandai selesai.')">
                            @csrf
                            <button class="btn btn-success btn-sm" type="submit"><x-icon name="check" :size="16" /> Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('admin.claims.reject', $claim) }}" class="inline-form">
                            @csrf
                            <input class="input input-sm" name="admin_note" placeholder="Alasan penolakan">
                            <button class="btn btn-danger btn-sm" type="submit"><x-icon name="x" :size="16" /> Tolak</button>
                        </form>
                    @elseif ($claim->status === 'approved' && ! $claim->handoverTransaction)
                        <a href="{{ route('admin.handovers.index') }}" class="btn btn-primary btn-sm"><x-icon name="gift" :size="16" /> Catat Serah Terima</a>
                    @elseif ($claim->handoverTransaction)
                        <a href="{{ route('admin.handovers.receipt', $claim->handoverTransaction) }}" target="_blank" class="btn btn-light btn-sm"><x-icon name="file-text" :size="16" /> Bukti Serah Terima</a>
                    @endif
                    <form method="POST" action="{{ route('admin.claims.destroy', $claim) }}" onsubmit="return confirm('Hapus klaim ini?')">
                        @csrf @method('DELETE')
                        <button class="icon-btn" type="submit" title="Hapus"><x-icon name="trash" :size="17" /></button>
                    </form>
                </div>
            </div>
        @empty
            <div class="panel" style="grid-column:1/-1">
                <div class="empty">
                    <x-icon name="handshake" :size="44" />
                    <strong>Belum ada klaim</strong>
                    <span>Klaim dari pengguna akan muncul di sini untuk ditinjau.</span>
                </div>
            </div>
        @endforelse
    </div>

    {{ $claims->links('vendor.pagination.findit') }}
@endsection
