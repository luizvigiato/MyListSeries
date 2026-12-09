<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('notes/index', [
            'notes' => $request->user()->notes()->latest()->latest('id')->get(['id', 'content']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->notes()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, Note $note): RedirectResponse
    {
        Gate::authorize('update', $note);

        $note->update($this->validated($request));

        return back();
    }

    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $note->delete();

        return back();
    }

    /** @return array{content: string} */
    private function validated(Request $request): array
    {
        /** @var array{content: string} */
        return $request->validate(['content' => ['required', 'string', 'max:500']]);
    }
}
