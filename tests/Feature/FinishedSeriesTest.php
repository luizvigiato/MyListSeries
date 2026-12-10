<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Watched it all": finished series leave "Continue watching" but stay in My list. */
class FinishedSeriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_marks_and_unmarks_a_series_as_finished()
    {
        $series = Series::factory()->create();
        $this->actingAs($series->user);

        $this->patch(route('series.finished', $series), ['finished' => true])->assertRedirect();
        $this->assertNotNull($series->fresh()->finished_at);

        $this->patch(route('series.finished', $series), ['finished' => false])->assertRedirect();
        $this->assertNull($series->fresh()->finished_at);
    }

    public function test_only_the_owner_can_mark_it()
    {
        $series = Series::factory()->create(['is_public' => true]);

        $this->actingAs(User::factory()->create())
            ->patch(route('series.finished', $series), ['finished' => true])
            ->assertForbidden();
        $this->assertNull($series->fresh()->finished_at);
    }

    public function test_finished_series_leave_continue_watching_and_friends_watching_but_stay_in_my_list()
    {
        [$me, $friend] = User::factory(2)->create();
        Friendship::create(['requester_id' => $me->id, 'addressee_id' => $friend->id, 'accepted_at' => now()]);
        $watching = Series::factory()->for($me)->create();
        $done = Series::factory()->for($me)->create(['finished_at' => now()]);
        $friendWatching = Series::factory()->for($friend)->create(['is_public' => true]);
        Series::factory()->for($friend)->create(['is_public' => true, 'finished_at' => now()]);

        $this->actingAs($me)->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->has('continueWatching', 1)
            ->where('continueWatching.0.id', $watching->id)
            ->has('friendsWatching', 1)
            ->where('friendsWatching.0.id', $friendWatching->id));

        $this->get(route('series.index'))->assertInertia(fn ($page) => $page
            ->has('series', 2)
            ->where('series', fn ($cards) => collect($cards)->firstWhere('id', $done->id)['finished'] === true));
    }

    public function test_watching_a_new_episode_or_season_reopens_it()
    {
        $series = Series::factory()->create(['finished_at' => now()]);
        $this->actingAs($series->user);

        $this->patch(route('series.next-episode', $series));
        $this->assertNull($series->fresh()->finished_at);

        $series->update(['finished_at' => now()]);
        $this->patch(route('series.next-season', $series));
        $this->assertNull($series->fresh()->finished_at);
    }
}
