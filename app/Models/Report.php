<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Report extends Model
{
    protected $fillable = [
        'user_id', 'type', 'title', 'description', 'category_id', 'location_id',
        'event_date', 'photo', 'contact', 'status', 'admin_note',
        // Legacy columns kept for backward compatibility during migration.
        'item_name', 'item_photo', 'item_color', 'item_brand', 'item_condition',
    ];

    protected $casts = ['event_date' => 'date'];

    protected static function booted(): void
    {
        // Legacy schemas require item_name, so keep it in sync with the title.
        static::creating(function (self $report) {
            if (blank($report->item_name)) {
                $report->item_name = $report->title;
            }
        });
    }

    public const STATUS_LABELS = [
        'pending' => 'Menunggu verifikasi',
        'approved' => 'Aktif',
        'rejected' => 'Ditolak',
        'resolved' => 'Selesai',
    ];

    public const TYPE_LABELS = [
        'lost' => 'Hilang',
        'found' => 'Ditemukan',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /** Laporan yang boleh dilihat semua orang. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereIn('status', ['approved', 'resolved']);
    }

    /** Filter daftar laporan berdasarkan query string halaman. */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(filled($filters['type'] ?? null), fn ($q) => $q->where('type', $filters['type']))
            ->when(filled($filters['status'] ?? null), fn ($q) => $q->where('status', $filters['status']))
            ->when(filled($filters['category'] ?? null), fn ($q) => $q->where('category_id', $filters['category']))
            ->when(filled($filters['location'] ?? null), fn ($q) => $q->where('location_id', $filters['location']))
            ->when(filled($filters['q'] ?? null), function (Builder $q) use ($filters) {
                $term = '%'.$filters['q'].'%';

                $q->where(function (Builder $w) use ($term) {
                    $w->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('contact', 'like', $term);
                });
            });
    }

    /** Sorting yang aman (whitelist) untuk halaman daftar laporan. */
    public function scopeSorted(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'oldest' => $query->oldest(),
            'title' => $query->orderBy('title'),
            'event_date' => $query->orderByDesc('event_date'),
            'event_date_asc' => $query->orderBy('event_date'),
            default => $query->latest(),
        };
    }

    public function getPhotoUrlAttribute(): ?string
    {
        $path = $this->photo ?: $this->item_photo;

        return $path ? asset('storage/'.$path) : null;
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->normalizedType()] ?? ucfirst((string) $this->type);
    }

    public function getExcerptAttribute(): string
    {
        return Str::limit((string) $this->description, 120);
    }

    public function getTitleAttribute($value): string
    {
        return $value ?: ($this->attributes['item_name'] ?? 'Laporan tanpa judul');
    }

    public function normalizedType(): string
    {
        return match ($this->attributes['type'] ?? $this->type) {
            'hilang' => 'lost',
            'ditemukan' => 'found',
            default => (string) ($this->attributes['type'] ?? $this->type),
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->normalizedStatus()] ?? ucfirst((string) $this->status);
    }

    public function normalizedStatus(): string
    {
        return match ($this->attributes['status'] ?? $this->status) {
            'published' => 'approved',
            'returned' => 'resolved',
            default => (string) ($this->attributes['status'] ?? $this->status),
        };
    }
}
