<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Report;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();
        $visible = Report::visible();

        $lostCount = (clone $visible)->where('type', 'lost')->count();
        $foundCount = (clone $visible)->where('type', 'found')->count();
        $resolvedCount = Report::where('status', 'resolved')->count();

        $pendingCount = $user->isStaff() ? Report::where('status', 'pending')->count() : 0;
        $pendingClaims = $user->isStaff() ? Claim::where('status', 'pending')->count() : 0;

        $recent = Report::visible()
            ->with(['category', 'location', 'user'])
            ->latest()
            ->take(6)
            ->get();

        return view('dashboard', [
            'lostCount' => $lostCount,
            'foundCount' => $foundCount,
            'resolvedCount' => $resolvedCount,
            'pendingCount' => $pendingCount,
            'pendingClaims' => $pendingClaims,
            'recent' => $recent,
        ]);
    }
}
