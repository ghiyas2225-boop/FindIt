<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Report::with(['category', 'location', 'user']);

        if ($request->boolean('mine')) {
            $query->where('user_id', $user->id);
        } elseif (! $user->isStaff()) {
            $query->visible();
        }

        $query->filter($request->only(['type', 'category', 'location', 'q']))
            ->sorted($request->input('sort'));

        return view('reports.index', [
            'reports' => $query->paginate(9)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('reports.create', [
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('reports', 'public');
        }

        $data['user_id'] = $request->user()->id;
        $data['status'] = $request->user()->isStaff() ? 'approved' : 'pending';

        Report::create($data);

        $message = $data['status'] === 'approved'
            ? 'Laporan berhasil dipublikasikan.'
            : 'Laporan berhasil dikirim dan menunggu verifikasi admin!';

        return redirect()->route('reports.index')->with('success', $message);
    }

    public function show(Request $request, Report $report)
    {
        $user = $request->user();
        $isOwner = $report->user_id === $user->id;

        abort_unless(
            in_array($report->normalizedStatus(), ['approved', 'resolved']) ||
            $isOwner ||
            $user->isStaff(),
            404
        );

        $report->load(['category', 'location', 'user', 'claims.user', 'claims.handoverTransaction']);

        return view('reports.show', [
            'report' => $report,
            'canManage' => $isOwner || $user->isStaff(),
            'canClaim' => ! $isOwner
                && $report->normalizedStatus() === 'approved'
                && ! $report->claims->where('user_id', $user->id)->whereIn('status', ['pending', 'approved'])->count(),
        ]);
    }

    public function edit(Request $request, Report $report)
    {
        $this->authorizeManage($request, $report);

        return view('reports.edit', [
            'report' => $report,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Report $report)
    {
        $this->authorizeManage($request, $report);

        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            if ($report->photo) {
                Storage::disk('public')->delete($report->photo);
            }
            $data['photo'] = $request->file('photo')->store('reports', 'public');
        }

        if ($request->boolean('remove_photo') && $report->photo) {
            Storage::disk('public')->delete($report->photo);
            $data['photo'] = null;
        }

        $report->update($data);

        return redirect()->route('reports.show', $report)->with('success', 'Laporan berhasil diperbarui.');
    }

    public function resolve(Request $request, Report $report)
    {
        $this->authorizeManage($request, $report);

        $report->update(['status' => 'resolved']);

        return back()->with(
            'success',
            'Laporan ditandai selesai. Semoga barangnya sudah kembali!'
        );
    }

    public function destroy(Request $request, Report $report)
    {
        $this->authorizeManage($request, $report);

        foreach ([$report->photo, $report->item_photo] as $photo) {
            if ($photo) {
                Storage::disk('public')->delete($photo);
            }
        }

        $report->delete();

        return redirect()
            ->route('reports.index', ['mine' => 1])
            ->with('success', 'Laporan dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => 'required|in:lost,found',
            'title' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'category_id' => 'required|exists:categories,id',
            'location_id' => 'required|exists:locations,id',
            'event_date' => 'required|date|before_or_equal:today',
            'contact' => 'nullable|string|max:60',
            'photo' => 'nullable|image|max:3072',
        ]);
    }

    private function authorizeManage(Request $request, Report $report): void
    {
        abort_unless(
            $report->user_id === $request->user()->id ||
            $request->user()->isStaff(),
            403
        );
    }
}
