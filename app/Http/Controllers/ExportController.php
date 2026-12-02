<?php

namespace App\Http\Controllers;

use App\Exports\ReportsExport;
use App\Models\Report;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function reportsExcel(Request $request)
    {
        $query = $this->query($request)->with(['user', 'category', 'location']);

        return Excel::download(
            new ReportsExport($query),
            'laporan-findit-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    private function query(Request $request)
    {
        return Report::query()
            ->filter($request->only(['type', 'status', 'category', 'location', 'q']))
            ->sorted($request->input('sort'));
    }
}
