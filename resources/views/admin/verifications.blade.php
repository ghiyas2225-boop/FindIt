@extends('layouts.app')

@section('title', 'Verifikasi Laporan')
@section('heading', 'Verifikasi Laporan')
@section('subheading', 'Tinjau laporan baru sebelum tampil untuk umum.')

@section('content')
    <div class="panel">
        @forelse ($reports as $report)
            <div class="verify-item">
                <div class="verify-thumb">
                    @if ($report->photo_url)
                        <img src="{{ $report->photo_url }}" alt="">
                    @else
                        <x-icon name="image" :size="30" />
                    @endif
                </div>

                <div>
                    @php $type = method_exists($report, 'normalizedType') ? $report->normalizedType() : $report->type; @endphp
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                        <span class="badge plain {{ $type }}">{{ $report->type_label }}</span>
                        <a href="{{ route('reports.show', $report) }}" style="font-weight:700;font-size:16px">{{ $report->title }}</a>
                    </div>
                    @if ($report->description)
                        <p style="color:var(--muted);font-size:14px;margin:6px 0">{{ \Illuminate\Support\Str::limit($report->description, 140) }}</p>
                    @endif
                    <div class="meta">
                        <span><x-icon name="user" :size="15" /> {{ $report->user->name }}</span>
                        @if ($report->location)<span><x-icon name="map-pin" :size="15" /> {{ $report->location->name }}</span>@endif
                        @if ($report->category)<span><x-icon name="tag" :size="15" /> {{ $report->category->name }}</span>@endif
                        <span><x-icon name="clock" :size="15" /> {{ $report->created_at->diffForHumans() }}</span>
                    </div>
                </div>

                <div class="verify-actions">
                    <form method="POST" action="{{ route('admin.verifications.approve', $report) }}">
                        @csrf
                        <button class="btn btn-success btn-sm btn-block" type="submit"><x-icon name="check" :size="16" /> Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('admin.verifications.reject', $report) }}">
                        @csrf
                        <input class="input" name="admin_note" placeholder="Alasan penolakan (opsional)">
                        <button class="btn btn-danger btn-sm" type="submit"><x-icon name="x" :size="16" /> Tolak</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="empty">
                <x-icon name="shield-check" :size="44" />
                <strong>Semua laporan sudah ditinjau</strong>
                <span>Tidak ada laporan yang menunggu verifikasi.</span>
            </div>
        @endforelse
    </div>
@endsection
