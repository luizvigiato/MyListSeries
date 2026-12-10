<?php

namespace App\Http\Controllers;

use App\Http\Requests\SeriesRequest;
use App\Models\Note;
use App\Models\Series;
use App\Models\Title;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SeriesController extends Controller
{
    public function __construct(private ImageStore $images) {}

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'stream' => (string) $request->query('stream'),
        ];
        $mine = $request->user()->series();

        // shortcut: no pagination; add it if lists grow past a few hundred series.
        $series = (clone $mine)->with('title')
            ->when($filters['q'] !== '', fn ($query) => $query->whereHas('title', fn ($title) => $title->matching($filters['q'])))
            ->when($filters['stream'] !== '', fn ($query) => $query->where('stream', $filters['stream']))
            ->latest('updated_at')
            ->get();

        return Inertia::render('series/index', [
            'series' => Series::cardsFor($request->user(), $series),
            'filters' => $filters,
            'streams' => (clone $mine)->whereNotNull('stream')->distinct()->orderBy('stream')->pluck('stream'),
            'total' => (clone $mine)->count(),
        ]);
    }

    public function show(Request $request, Series $series): Response
    {
        // Not 403: someone else's series must not reveal that it exists.
        abort_unless($request->user()->can('view', $series), 404);

        $mine = $series->user_id === $request->user()->id;
        // Titles from before synopses existed, or whose lookup failed, are looked up on first view.
        $series->title->describeLater();

        return Inertia::render('series/show', [
            'series' => [...$series->toCard(), 'comment' => $series->comment, 'description' => $series->title->description, 'description_source' => $series->title->description_source],
            'canEdit' => $request->user()->can('update', $series),
            'owner' => $series->user->only(['id', 'name', 'avatar']),
            // Someone else's series: my own series of the same title, if I have it.
            'mine' => $mine ? null : $request->user()->series()->where('title_id', $series->title_id)->value('id'),
            'friendsRating' => Series::friendsRatings($request->user(), [$series->title_id])->first(),
            // Friends' public series of this title: progress, rating and comment.
            'friendsActivity' => Series::query()
                ->where('title_id', $series->title_id)
                ->where('is_public', true)
                ->whereIn('user_id', $request->user()->friendIds())
                ->with('user')
                ->latest('updated_at')
                ->get()
                ->map(fn (Series $friendSeries) => [
                    'id' => $friendSeries->id,
                    'user' => $friendSeries->user->only(['id', 'name', 'avatar']),
                    'rating' => $friendSeries->rating,
                    'season' => $friendSeries->season,
                    'episode' => $friendSeries->episode,
                    'comment' => $friendSeries->comment,
                ]),
        ]);
    }

    /** Rating and comment edited right on the series page. */
    public function review(Request $request, Series $series): RedirectResponse
    {
        Gate::authorize('update', $series);

        $series->update($request->validate([
            'rating' => ['nullable', 'integer', 'between:0,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('series.saved')]);

        return back();
    }

    public function nextEpisode(Series $series): RedirectResponse
    {
        Gate::authorize('update', $series);

        // Watching more means it isn't finished (a new episode came out).
        $series->update(['episode' => $series->episode + 1, 'finished_at' => null]);

        return back();
    }

    public function nextSeason(Series $series): RedirectResponse
    {
        Gate::authorize('update', $series);

        $series->update(['season' => $series->season + 1, 'episode' => 1, 'finished_at' => null]);

        return back();
    }

    /** "Watched it all" (or undo): finished series leave "Continue watching". */
    public function finished(Request $request, Series $series): RedirectResponse
    {
        Gate::authorize('update', $series);

        $request->validate(['finished' => ['required', 'boolean']]);
        $series->update(['finished_at' => $request->boolean('finished') ? now() : null]);

        return back();
    }

    public function create(Request $request): Response
    {
        // "Found it → add" from a note: prefill the name (only the user's own notes).
        $note = $request->user()->notes()->find($request->integer('from_note'));

        // "Add to my list" from a friend's series: prefill name, stream and cover.
        $copy = $request->filled('copy_from')
            ? Series::visibleTo($request->user())->with('title')->findOrFail($request->integer('copy_from'))
            : null;

        return Inertia::render('series/form', [
            'series' => null,
            'myTitles' => $this->myTitles($request),
            'fromNote' => $note?->only(['id', 'content']),
            'copyFrom' => $copy ? [
                'id' => $copy->id,
                'name' => $copy->title->name,
                'stream' => $copy->stream,
                'cover_url' => $copy->cover_url,
            ] : null,
        ]);
    }

    public function store(SeriesRequest $request): RedirectResponse
    {
        $series = $request->user()->series()->make($request->seriesData());
        $series->cover = $this->newCover($request) ?? $this->copiedCover($request);
        $series->save();
        $series->title->describeLater();

        $removed = $this->removeNotesFor($request, $series);
        $message = $removed > 0
            ? trans_choice('series.added_notes_removed', $removed, ['count' => $removed])
            : __('series.saved');
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('series.index');
    }

    /** Uploaded file first, then an image link (AniList pick or pasted); null when neither was sent. */
    private function newCover(SeriesRequest $request): ?string
    {
        if ($request->hasFile('cover')) {
            return $this->images->store($request->file('cover'), ImageStore::COVER);
        }

        if (! $request->filled('cover_remote')) {
            return null;
        }

        return $this->images->storeRemote($request->string('cover_remote'), ImageStore::COVER)
            ?? throw ValidationException::withMessages(['cover_remote' => __('covers.download_failed')]);
    }

    /** A copy of the cover of the friend's series the form came from, if still visible. */
    private function copiedCover(SeriesRequest $request): ?string
    {
        $source = $request->filled('copy_from')
            ? Series::visibleTo($request->user())->find($request->integer('copy_from'))
            : null;

        return $source?->cover ? $this->images->copy($source->cover) : null;
    }

    /**
     * Notes that disappear when the series is added (§13): the note the form
     * came from, plus the user's notes whose normalized text equals the title.
     * No "contains" matching: "something like Naruto" is not "Naruto".
     */
    private function removeNotesFor(SeriesRequest $request, Series $series): int
    {
        $normalized = $series->title->normalized_name;

        $ids = $request->user()->notes()->get(['id', 'content'])
            ->filter(fn (Note $note) => $note->id === $request->integer('from_note')
                || Title::normalize($note->content) === $normalized)
            ->modelKeys();

        return $ids ? $request->user()->notes()->whereKey($ids)->delete() : 0;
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

        $new = $this->newCover($request);

        if ($new || $request->boolean('remove_cover')) {
            $this->images->delete($series->cover);
            $series->cover = $new;
        }

        $series->save();
        $series->title->describeLater(); // the name may have changed to a new title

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
