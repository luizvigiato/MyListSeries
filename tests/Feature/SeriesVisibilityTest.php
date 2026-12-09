<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** PLANEJAMENTO §10.6: who sees a series. */
class SeriesVisibilityTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, bool, bool}> */
    public static function cases(): array
    {
        return [
            'owner, private' => ['owner', false, true],
            'owner, public' => ['owner', true, true],
            'friend, private' => ['friend', false, false],
            'friend, public' => ['friend', true, true],
            'stranger, private' => ['stranger', false, false],
            'stranger, public' => ['stranger', true, false],
            'pending request, public' => ['pending', true, false],
        ];
    }

    #[DataProvider('cases')]
    public function test_visibility(string $viewer, bool $public, bool $visible)
    {
        $owner = User::factory()->create();
        $series = Series::factory()->for($owner)->create(['is_public' => $public]);
        $user = $viewer === 'owner' ? $owner : User::factory()->create();

        if (in_array($viewer, ['friend', 'pending'], true)) {
            Friendship::create([
                'requester_id' => $owner->id,
                'addressee_id' => $user->id,
                'accepted_at' => $viewer === 'friend' ? now() : null,
            ]);
        }

        $this->assertSame($visible, $user->can('view', $series), 'policy');
        $this->assertSame($visible, Series::visibleTo($user)->whereKey($series->id)->exists(), 'scope');
        $this->actingAs($user)->get(route('series.show', $series))->assertStatus($visible ? 200 : 404);
    }

    public function test_friend_profile_shows_only_public_series()
    {
        [$me, $friend] = User::factory(2)->create();
        Friendship::create(['requester_id' => $me->id, 'addressee_id' => $friend->id, 'accepted_at' => now()]);
        $public = Series::factory()->for($friend)->create(['is_public' => true]);
        Series::factory()->for($friend)->create(['is_public' => false]);

        $this->actingAs($me)->get(route('friends.show', $friend))
            ->assertInertia(fn ($page) => $page
                ->component('friends/show')
                ->where('friend.id', $friend->id)
                ->missing('friend.email')
                ->has('series', 1)
                ->where('series.0.id', $public->id)
            );
    }

    public function test_profile_of_a_non_friend_is_not_found()
    {
        [$me, $stranger, $pending] = User::factory(3)->create();
        Friendship::create(['requester_id' => $me->id, 'addressee_id' => $pending->id]);
        $this->actingAs($me);

        $this->get(route('friends.show', $stranger))->assertNotFound();
        $this->get(route('friends.show', $pending))->assertNotFound();
    }

    public function test_friend_series_page_is_read_only_and_offers_copy()
    {
        [$me, $friend] = User::factory(2)->create();
        Friendship::create(['requester_id' => $me->id, 'addressee_id' => $friend->id, 'accepted_at' => now()]);
        $series = Series::factory()->for($friend)->create(['is_public' => true]);

        $this->actingAs($me)->get(route('series.show', $series))
            ->assertInertia(fn ($page) => $page
                ->where('canEdit', false)
                ->where('owner.id', $friend->id)
                ->where('mine', null)
            );
        $this->patch(route('series.next-episode', $series))->assertForbidden();
    }

    public function test_friendship_works_both_ways_whoever_asked()
    {
        [$requester, $addressee] = User::factory(2)->create();
        Friendship::create(['requester_id' => $requester->id, 'addressee_id' => $addressee->id, 'accepted_at' => now()]);

        foreach ([[$requester, $addressee], [$addressee, $requester]] as [$viewer, $owner]) {
            $public = Series::factory()->for($owner)->create(['is_public' => true]);
            $private = Series::factory()->for($owner)->create(['is_public' => false]);

            $this->actingAs($viewer)->get(route('series.show', $public))->assertOk();
            $this->get(route('series.show', $private))->assertNotFound();
            $this->get(route('friends.show', $owner))->assertInertia(fn ($page) => $page
                ->has('series', 1)->where('series.0.id', $public->id));
        }
    }
}
