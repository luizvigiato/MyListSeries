<?php

namespace App\Http\Controllers;

use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('dashboard', [
            // "Continue watching": the latest touched series first (§10.2), finished ones left out.
            'continueWatching' => Series::cardsFor($request->user(), $request->user()->series()
                ->whereNull('finished_at')
                ->with('title')
                ->latest('updated_at')
                ->limit(20)
                ->get()),
            // Public series of accepted friends, latest activity first.
            'friendsWatching' => $this->friendsWatching($request),
        ]);
    }

    /** @return Collection<int, non-empty-array<string, mixed>> */
    private function friendsWatching(Request $request): Collection
    {
        $series = Series::query()
            ->where('is_public', true)
            ->whereNull('finished_at')
            ->whereIn('user_id', $request->user()->friendIds())
            ->with(['title', 'user'])
            ->latest('updated_at')
            ->limit(20)
            ->get();

        return Series::cardsFor($request->user(), $series)->map(fn (array $card, int $i) => [
            ...$card,
            'owner' => $series[$i]->user->only(['id', 'name']),
            'updated_at' => $series[$i]->updated_at?->toIso8601String(),
        ]);
    }
}
