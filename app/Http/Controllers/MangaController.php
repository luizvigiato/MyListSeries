<?php

namespace App\Http\Controllers;

use App\Http\Requests\MangaRequest;
use App\Models\Manga;
use App\Models\Note;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MangaController extends Controller
{
    public function __construct(private ImageStore $images) {}

    public function index(Request $request): Response
    {
        // shortcut: no pagination; add it if lists grow past a few hundred mangas.
        $mangas = $request->user()->mangas()
            ->orderByRaw('finished_at is not null')
            ->latest('updated_at')
            ->get();

        return Inertia::render('mangas/index', [
            'mangas' => $mangas->map(fn (Manga $manga) => $manga->toCard())->values(),
        ]);
    }

    public function create(Request $request): Response
    {
        // "Found it → add" from a note: prefill the name (only the user's own notes).
        $note = $request->user()->notes()->find($request->integer('from_note'));

        return Inertia::render('mangas/form', ['manga' => null, 'fromNote' => $note?->only(['id', 'content'])]);
    }

    public function store(MangaRequest $request): RedirectResponse
    {
        $manga = $request->user()->mangas()->make($request->mangaData());
        $manga->cover = $this->newCover($request);
        $manga->save();

        $removed = Note::removeFor($request->user(), $manga->name, $request->integer('from_note'));
        $message = $removed > 0
            ? trans_choice('manga.added_notes_removed', $removed, ['count' => $removed])
            : __('manga.saved');
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('mangas.index');
    }

    public function edit(Manga $manga): Response
    {
        Gate::authorize('update', $manga);

        return Inertia::render('mangas/form', [
            'manga' => [...$manga->toCard(), 'comment' => $manga->comment],
        ]);
    }

    public function update(MangaRequest $request, Manga $manga): RedirectResponse
    {
        Gate::authorize('update', $manga);

        $manga->fill($request->mangaData());

        $new = $this->newCover($request);

        if ($new || $request->boolean('remove_cover')) {
            $this->images->delete($manga->cover);
            $manga->cover = $new;
        }

        $manga->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('manga.saved')]);

        return to_route('mangas.index');
    }

    public function destroy(Manga $manga): RedirectResponse
    {
        Gate::authorize('delete', $manga);

        $manga->delete();
        $this->images->delete($manga->cover);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('manga.deleted')]);

        return to_route('mangas.index');
    }

    public function nextChapter(Manga $manga): RedirectResponse
    {
        Gate::authorize('update', $manga);

        // Reading more means it isn't finished (a new chapter came out).
        $manga->update(['chapter' => min($manga->chapter + 1, 65535), 'finished_at' => null]);

        return back();
    }

    /** "Read it all" (or undo). */
    public function finished(Request $request, Manga $manga): RedirectResponse
    {
        Gate::authorize('update', $manga);

        $request->validate(['finished' => ['required', 'boolean']]);
        $manga->update(['finished_at' => $request->boolean('finished') ? now() : null]);

        return back();
    }

    /** Uploaded file first, then an image link (AniList pick or pasted); null when neither was sent. */
    private function newCover(MangaRequest $request): ?string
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
}
