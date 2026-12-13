<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FriendController extends Controller
{
    public function index(Request $request): Response
    {
        $me = $request->user();
        $rows = Friendship::query()
            ->where('requester_id', $me->id)
            ->orWhere('addressee_id', $me->id)
            ->with(['requester', 'addressee'])
            ->latest()
            ->get();

        $entry = fn (Friendship $row) => [
            'id' => $row->id,
            'user' => $this->publicProfile($row->requester_id === $me->id ? $row->addressee : $row->requester),
        ];

        $q = trim((string) $request->query('q'));

        return Inertia::render('friends/index', [
            'friends' => $rows->whereNotNull('accepted_at')->map($entry)->sortBy('user.name')->values(),
            'incoming' => $rows->whereNull('accepted_at')->where('addressee_id', $me->id)->map($entry)->values(),
            'outgoing' => $rows->whereNull('accepted_at')->where('requester_id', $me->id)->map($entry)->values(),
            'q' => $q,
            'results' => mb_strlen($q) >= 3 ? $this->search($me, $q, $rows) : [],
        ]);
    }

    /** A friend's profile with their public series; 404 for anyone else (§10.5). */
    public function show(Request $request, User $user): Response
    {
        abort_unless($request->user()->isFriendWith($user), 404);

        return Inertia::render('friends/show', [
            'friend' => $this->publicProfile($user),
            'series' => $user->series()->where('is_public', true)->with('title')->latest('updated_at')->get()->map->toCard(),
        ]);
    }

    /** Send a request; if the other person already asked me, this accepts it. */
    public function store(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();

        if ($me->is($user)) {
            throw ValidationException::withMessages(['friend' => __('friends.not_yourself')]);
        }

        $existing = Friendship::between($me, $user);

        if (! $existing) {
            Friendship::create(['requester_id' => $me->id, 'addressee_id' => $user->id]);
        } elseif ($existing->accepted_at === null && $existing->addressee_id === $me->id) {
            $existing->update(['accepted_at' => now()]);
        }

        return back();
    }

    public function update(Friendship $friendship): RedirectResponse
    {
        Gate::authorize('update', $friendship);

        $friendship->update(['accepted_at' => now()]);

        return back();
    }

    public function destroy(Friendship $friendship): RedirectResponse
    {
        Gate::authorize('delete', $friendship);

        $friendship->delete();

        return back();
    }

    /**
     * Name contains the text (any case) or email is exactly it. Results never
     * carry email or phone: only what anyone may see (§10.5).
     *
     * @param  Collection<int, Friendship>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function search(User $me, string $q, $rows): array
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($q)).'%';

        return User::query()
            ->whereKeyNot($me->id)
            ->where(fn ($query) => $query
                ->whereRaw("lower(name) like ? escape '!'", [$like])
                ->orWhere('email', mb_strtolower($q)))
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(function (User $user) use ($me, $rows) {
                $row = $rows->first(fn (Friendship $f) => $f->involves($user));

                return [
                    ...$this->publicProfile($user),
                    'friendship_id' => $row?->id,
                    'status' => match (true) {
                        $row === null => 'none',
                        $row->accepted_at !== null => 'friend',
                        $row->addressee_id === $me->id => 'incoming',
                        default => 'outgoing',
                    },
                ];
            })
            ->all();
    }

    /** @return array{id: int, name: string, avatar: string|null} */
    private function publicProfile(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'avatar' => $user->avatar];
    }
}
