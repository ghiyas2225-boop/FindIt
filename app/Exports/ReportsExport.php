<?php

namespace App\Exports;

use App\Models\Report;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class ReportsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
{
    public function __construct(private EloquentBuilder $query) {}

    public function query(): Builder|EloquentBuilder|Relation
    {
        return $this->query->orderBy('id');
    }

    public function headings(): array
    {
        return [
            'ID', 'Jenis', 'Nama Barang', 'Status', 'Kategori', 'Lokasi',
            'Tanggal Kejadian', 'Pelapor', 'Kontak', 'Deskripsi',
        ];
    }

    /**
     * @param  Report  $report
     */
    public function map(mixed $report): array
    {
        return [
            $report->id,
            $report->type_label,
            $report->title,
            $report->status_label,
            $report->category?->name ?? '-',
            $report->location?->name ?? '-',
            optional($report->event_date)->format('d/m/Y'),
            $report->user?->name ?? '-',
            $report->contact ?? '-',
            $report->description ?? '-',
        ];
    }

    public function title(): string
    {
        return 'Laporan FindIt';
    }
}
