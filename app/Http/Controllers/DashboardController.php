<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('dashboard', [
            // "Continue watching": the latest touched series first (§10.2).
            'continueWatching' => $request->user()->series()
                ->with('title')
                ->latest('updated_at')
                ->limit(20)
                ->get()
                ->map->toCard(),
        ]);
    }
}
