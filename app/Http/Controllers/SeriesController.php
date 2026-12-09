<?php

namespace App\Http\Controllers;

use App\Http\Requests\SeriesRequest;
use App\Models\Series;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SeriesController extends Controller
{
    public function __construct(private ImageStore $images) {}

    public function create(Request $request): Response
    {
        return Inertia::render('series/form', [
            'series' => null,
            'myTitles' => $this->myTitles($request),
        ]);
    }

    public function store(SeriesRequest $request): RedirectResponse
    {
        $series = $request->user()->series()->make($request->seriesData());
        $series->cover = $request->hasFile('cover')
            ? $this->images->store($request->file('cover'), ImageStore::COVER)
            : null;
        $series->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('series.saved')]);

        return to_route('series.index');
    }

    public function edit(Request $request, Series $series): Response
    {
        Gate::authorize('update', $series);

        return Inertia::render('series/form', [
            'series' => $this->formData($series),
            'myTitles' => $this->myTitles($request),
        ]);
    }

    public function update(SeriesRequest $request, Series $series): RedirectResponse
    {
        Gate::authorize('update', $series);

        $series->fill($request->seriesData());

        if ($request->hasFile('cover') || $request->boolean('remove_cover')) {
            $this->images->delete($series->cover);
            $series->cover = $request->hasFile('cover')
                ? $this->images->store($request->file('cover'), ImageStore::COVER)
                : null;
        }

        $series->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('series.saved')]);

        return to_route('series.index');
    }

    public function destroy(Series $series): RedirectResponse
    {
        Gate::authorize('delete', $series);

        $series->delete();
        $this->images->delete($series->cover);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('series.deleted')]);

        return to_route('series.index');
    }

    /**
     * title_id => series_id of the user's list, so the form can warn right after
     * a suggestion is picked ("you already have this series").
     *
     * @return array<int, int>
     */
    private function myTitles(Request $request): array
    {
        return $request->user()->series()->pluck('id', 'title_id')->all();
    }

    /** @return array<string, mixed> */
    private function formData(Series $series): array
    {
        return [
            'id' => $series->id,
            'name' => $series->title->name,
            'stream' => $series->stream,
            'season' => $series->season,
            'episode' => $series->episode,
            'rating' => $series->rating,
            'comment' => $series->comment,
            'is_public' => $series->is_public,
            'cover_url' => $series->cover_url,
        ];
    }
}
