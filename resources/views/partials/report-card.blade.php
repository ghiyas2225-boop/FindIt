@php
    $type = method_exists($report, 'normalizedType') ? $report->normalizedType() : $report->type;
    $status = method_exists($report, 'normalizedStatus') ? $report->normalizedStatus() : $report->status;
@endphp
<a href="{{ route('reports.show', $report) }}" class="card-report">
    <div class="card-photo">
        @if ($report->photo_url)
            <img src="{{ $report->photo_url }}" alt="{{ $report->title }}" loading="lazy">
        @else
            <x-icon name="image" :size="44" />
        @endif
        <span class="badge {{ $type }}">
            <x-icon :name="$type === 'lost' ? 'search' : 'check-circle'" :size="14" />
            {{ $report->type_label }}
        </span>
        @if ($status !== 'approved')
            <span class="badge status {{ $status }}">{{ $report->status_label }}</span>
        @endif
    </div>

    <div class="card-body">
        <h4>{{ $report->title }}</h4>
        @if ($report->description)<p>{{ $report->description }}</p>@endif

        <div class="meta">
            @if ($report->location)<span><x-icon name="map-pin" :size="15" /> {{ $report->location->name }}</span>@endif
            @if ($report->category)<span><x-icon name="tag" :size="15" /> {{ $report->category->name }}</span>@endif
            <span><x-icon name="calendar" :size="15" /> {{ optional($report->event_date)->translatedFormat('d M Y') ?? $report->created_at->translatedFormat('d M Y') }}</span>
        </div>

        <div class="card-foot">
            <span class="by"><span class="avatar sm">{{ $report->user->initials }}</span> {{ $report->user->name }}</span>
            <span>{{ $report->created_at->diffForHumans() }}</span>
        </div>
    </div>
</a>
