<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\HandoverTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class HandoverTransactionController extends Controller
{
    public function index()
    {
        return view('handovers.index', [
            'handovers' => HandoverTransaction::with(['claim.report', 'claim.user', 'admin'])
                ->latest('handover_date')
                ->paginate(10),
            'approvedClaims' => Claim::with(['report', 'user'])
                ->where('status', 'approved')
                ->whereDoesntHave('handoverTransaction')
                ->oldest()
                ->get(),
        ]);
    }

    /**
     * Satu aksi melibatkan tiga tabel sekaligus di dalam satu transaksi
     * database: handover_transactions, claims, dan reports.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'claim_id' => ['required', 'exists:claims,id'],
            'receiver_name' => ['required', 'string', 'max:100'],
            'handover_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof_image' => ['nullable', 'image', 'max:3072'],
        ]);

        $claim = Claim::with('report')->findOrFail($data['claim_id']);

        abort_unless($claim->status === 'approved', 403, 'Klaim belum disetujui.');
        abort_if($claim->handoverTransaction()->exists(), 403, 'Serah terima untuk klaim ini sudah dicatat.');

        if ($request->hasFile('proof_image')) {
            $data['proof_image'] = $request->file('proof_image')->store('handovers', 'public');
        }

        $handover = DB::transaction(function () use ($data, $claim, $request) {
            $handover = HandoverTransaction::create([
                'claim_id' => $claim->id,
                'admin_id' => $request->user()->id,
                'receiver_name' => $data['receiver_name'],
                'handover_date' => $data['handover_date'],
                'proof_image' => $data['proof_image'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $claim->update(['status' => 'completed']);
            $claim->report->update(['status' => 'resolved']);

            return $handover;
        });

        return redirect()
            ->route('admin.handovers.receipt', $handover)
            ->with('success', 'Serah terima berhasil dicatat. Bukti PDF siap diunduh.');
    }

    public function receipt(HandoverTransaction $handover)
    {
        $handover->load(['claim.report.category', 'claim.report.location', 'claim.user', 'admin']);

        $qr = QrCode::format('svg')
            ->size(150)
            ->margin(1)
            ->generate(route('reports.show', $handover->claim->report));

        return view('handovers.receipt', [
            'handover' => $handover,
            'qr' => $qr,
        ]);
    }

    public function destroy(HandoverTransaction $handover)
    {
        if ($handover->proof_image) {
            Storage::disk('public')->delete($handover->proof_image);
        }

        DB::transaction(function () use ($handover) {
            $claim = $handover->claim;
            $handover->delete();
            $claim->update(['status' => 'approved']);
            $claim->report->update(['status' => 'resolved']);
        });

        return back()->with('success', 'Catatan serah terima dibatalkan.');
    }
}
