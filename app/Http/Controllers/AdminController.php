<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Models\Report;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function reports(Request $request)
    {
        $reports = Report::with(['user', 'category', 'location'])
            ->filter($request->only(['type', 'status', 'category', 'location', 'q']))
            ->sorted($request->input('sort'))
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports', [
            'reports' => $reports,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'stats' => [
                'total' => Report::count(),
                'pending' => Report::where('status', 'pending')->count(),
                'approved' => Report::where('status', 'approved')->count(),
                'resolved' => Report::where('status', 'resolved')->count(),
            ],
        ]);
    }

    public function approve(Report $report)
    {
        $report->update(['status' => 'approved', 'admin_note' => null]);

        return back()->with('success', 'Laporan disetujui.');
    }

    public function reject(Request $request, Report $report)
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:255']]);

        $report->update([
            'status' => 'rejected',
            'admin_note' => $data['admin_note'] ?? null,
        ]);

        return back()->with('success', 'Laporan ditolak.');
    }
}
