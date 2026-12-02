<?php

namespace App\Http\Controllers;

use App\Models\Report;

class LandingController extends Controller
{
    public function __invoke()
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('landing', [
            'lostCount' => Report::visible()->where('type', 'lost')->count(),
            'foundCount' => Report::visible()->where('type', 'found')->count(),
            'resolvedCount' => Report::where('status', 'resolved')->count(),
            'recent' => Report::visible()->with(['category', 'location', 'user'])->latest()->take(3)->get(),
        ]);
    }
}
