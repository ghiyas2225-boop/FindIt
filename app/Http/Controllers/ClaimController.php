<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClaimController extends Controller
{
    public function index(Request $request)
    {
        $claims = Claim::with(['report.category', 'report.location', 'user', 'handoverTransaction'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(function ($w) use ($term) {
                    $w->whereHas('report', fn ($r) => $r->where('title', 'like', $term))
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('claims.index', compact('claims'));
    }

    public function store(Request $request, Report $report)
    {
        $user = $request->user();

        abort_if($report->user_id === $user->id, 403, 'Kamu tidak bisa mengklaim laporanmu sendiri.');
        abort_unless($report->normalizedStatus() === 'approved', 403, 'Laporan ini tidak dapat diklaim.');

        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        $already = $report->claims()
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($already) {
            return back()->with('success', 'Klaim kamu untuk laporan ini sudah dikirim.');
        }

        $report->claims()->create([
            'user_id' => $user->id,
            'message' => $data['message'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Klaim terkirim! Admin akan menghubungimu setelah memverifikasi.');
    }

    public function approve(Claim $claim)
    {
        abort_unless($claim->status === 'pending', 403, 'Klaim ini sudah diproses.');

        DB::transaction(function () use ($claim) {
            // 1. Setujui klaim terpilih.
            $claim->update(['status' => 'approved', 'admin_note' => null]);

            // 2. Tolak klaim lain pada laporan yang sama.
            Claim::where('report_id', $claim->report_id)
                ->where('id', '!=', $claim->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'admin_note' => 'Barang sudah diklaim oleh pengguna lain.',
                ]);

            // 3. Tandai laporan selesai (barang sudah ada pemiliknya).
            $claim->report->update(['status' => 'resolved']);
        });

        return back()->with('success', 'Klaim disetujui. Lanjutkan dengan pencatatan serah terima barang.');
    }

    public function reject(Request $request, Claim $claim)
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        $claim->update([
            'status' => 'rejected',
            'admin_note' => $data['admin_note'] ?? 'Klaim tidak valid.',
        ]);

        return back()->with('success', 'Klaim ditolak.');
    }

    public function destroy(Claim $claim)
    {
        $claim->delete();

        return back()->with('success', 'Klaim dihapus.');
    }
}
