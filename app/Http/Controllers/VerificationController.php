<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function index()
    {
        return view('admin.verifications', [
            'reports' => Report::with(['category', 'location', 'user'])
                ->where('status', 'pending')
                ->oldest()
                ->get(),
        ]);
    }

    public function approve(Report $report)
    {
        $report->update([
            'status' => 'approved',
            'admin_note' => null,
        ]);

        return back()->with(
            'success',
            "Laporan \"{$report->title}\" berhasil disetujui dan kini tampil untuk umum."
        );
    }

    public function reject(Request $request, Report $report)
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:255']]);

        $report->update([
            'status' => 'rejected',
            'admin_note' => $data['admin_note'] ?? null,
        ]);

        return back()->with('success', "Laporan \"{$report->title}\" ditolak.");
    }
}
