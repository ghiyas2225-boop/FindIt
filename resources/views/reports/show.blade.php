@extends('layouts.app')

@php
    $me = auth()->user();
    $type = $report->normalizedType();
    $status = $report->normalizedStatus();
    $isOwner = $report->user_id === $me->id;
@endphp

@section('title', $report->title)
@section('heading', 'Detail Laporan')
@section('subheading', 'Informasi lengkap barang yang dilaporkan.')

@section('actions')
    @if ($canManage)
        <a href="{{ route('reports.edit', $report) }}" class="btn btn-light btn-sm topbar-btn"><x-icon name="edit" :size="16" /> Edit</a>
    @endif
@endsection

@section('content')
    <a href="{{ url()->previous() === url()->current() ? route('reports.index') : url()->previous() }}" class="back">
        <x-icon name="arrow-left" :size="16" /> Kembali
    </a>

    <div class="detail">
        <div class="detail-photo">
            @if ($report->photo_url)
                <img src="{{ $report->photo_url }}" alt="{{ $report->title }}">
            @else
                <x-icon name="image" :size="64" />
            @endif
        </div>

        <div class="panel">
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <span class="badge plain {{ $type }}">{{ $report->type_label }}</span>
                <span class="badge {{ $status }}">{{ $report->status_label }}</span>
            </div>

            <h2>{{ $report->title }}</h2>
            @if ($report->description)
                <p style="color:var(--muted)">{{ $report->description }}</p>
            @endif

            @if ($status === 'rejected' && $report->admin_note)
                <div class="alert alert-error" style="margin:18px 0 0"><x-icon name="alert" /> <span>Catatan admin: {{ $report->admin_note }}</span></div>
            @endif

            <div class="info-list">
                <div class="info-item">
                    <span class="ic"><x-icon name="map-pin" /></span>
                    <div><small>Lokasi</small><strong>{{ $report->location?->name ?? '—' }}</strong></div>
                </div>
                <div class="info-item">
                    <span class="ic"><x-icon name="tag" /></span>
                    <div><small>Kategori</small><strong>{{ $report->category?->name ?? '—' }}</strong></div>
                </div>
                <div class="info-item">
                    <span class="ic"><x-icon name="calendar" /></span>
                    <div><small>Tanggal kejadian</small><strong>{{ optional($report->event_date)->translatedFormat('l, d F Y') ?? $report->created_at->translatedFormat('l, d F Y') }}</strong></div>
                </div>
                <div class="info-item">
                    <span class="ic"><x-icon name="user" /></span>
                    <div><small>Dilaporkan oleh</small><strong>{{ $report->user->name }}</strong></div>
                </div>
                @if ($report->contact)
                    <div class="info-item">
                        <span class="ic"><x-icon name="phone" /></span>
                        <div><small>Kontak</small><strong>{{ $report->contact }}</strong></div>
                    </div>
                @endif
            </div>

            @if ($canManage)
                <div class="actions">
                    @if ($status === 'approved')
                        <form method="POST" action="{{ route('reports.resolve', $report) }}">
                            @csrf
                            <button class="btn btn-success" type="submit"><x-icon name="check-circle" :size="18" /> Tandai Selesai</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('reports.destroy', $report) }}" onsubmit="return confirm('Hapus laporan ini?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger" type="submit"><x-icon name="trash" :size="18" /> Hapus</button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <div class="grid-2 detail-extra">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h3>Klaim Barang</h3>
                    <p>{{ $report->claims->count() }} klaim tercatat</p>
                </div>
                <span class="chip-soft"><x-icon name="handshake" :size="15" /> {{ $report->claims->where('status', 'completed')->count() }} selesai</span>
            </div>

            @if ($canClaim)
                <form method="POST" action="{{ route('claims.store', $report) }}" class="claim-form">
                    @csrf
                    <div class="field">
                        <label for="message">Ajukan klaim</label>
                        <textarea class="input" id="message" name="message" placeholder="Jelaskan ciri khusus barang agar admin yakin ini milikmu…" required></textarea>
                    </div>
                    <button class="btn btn-primary" type="submit"><x-icon name="handshake" :size="18" /> Kirim Klaim</button>
                </form>
            @endif

            @forelse ($report->claims as $claim)
                <div class="claim-item">
                    <span class="avatar sm">{{ $claim->user->initials }}</span>
                    <div class="claim-body">
                        <div class="claim-top">
                            <strong>{{ $claim->user->name }}</strong>
                            <span class="badge {{ $claim->status === 'completed' ? 'approved' : $claim->status }}">{{ $claim->status_label }}</span>
                        </div>
                        <p>{{ $claim->message }}</p>
                        @if ($claim->admin_note)
                            <small class="claim-note">Catatan admin: {{ $claim->admin_note }}</small>
                        @endif
                        @if ($claim->handoverTransaction)
                            <small class="claim-note">Diserahkan pada {{ $claim->handoverTransaction->handover_date->translatedFormat('d M Y') }} kepada {{ $claim->handoverTransaction->receiver_name }}.</small>
                        @endif
                    </div>
                    @if ($me->isStaff())
                        <div class="claim-actions">
                            @if ($claim->status === 'pending')
                                <form method="POST" action="{{ route('admin.claims.approve', $claim) }}" onsubmit="return confirm('Setujui klaim ini?')">
                                    @csrf
                                    <button class="icon-btn ok" title="Setujui"><x-icon name="check" :size="17" /></button>
                                </form>
                                <form method="POST" action="{{ route('admin.claims.reject', $claim) }}">
                                    @csrf
                                    <button class="icon-btn" title="Tolak"><x-icon name="x" :size="17" /></button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="empty" style="padding:32px 12px">
                    <x-icon name="handshake" :size="36" />
                    <strong>Belum ada klaim</strong>
                    <span>Klaim dari pengguna akan tampil di sini.</span>
                </div>
            @endforelse
        </div>

        <div class="panel qr-panel">
            <div class="panel-head">
                <div>
                    <h3>QR Code Laporan</h3>
                    <p>Pindai untuk membuka halaman ini.</p>
                </div>
                <span class="qr-badge"><x-icon name="qr" :size="18" /></span>
            </div>
            <div class="qr-box">
                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(190)->margin(1)->generate(route('reports.show', $report)) !!}
            </div>
            <p class="qr-caption">Tempel QR ini di papan pengumuman sekolah agar teman lain mudah menemukan laporanmu.</p>
        </div>
    </div>
@endsection
