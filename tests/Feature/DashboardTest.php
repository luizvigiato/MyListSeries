<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_goes_to_the_dashboard()
    {
        $this->get(route('home'))->assertRedirect('/dashboard');
    }

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_continue_watching_puts_the_last_bumped_series_first()
    {
        $user = User::factory()->create();
        $old = Series::factory()->for($user)->create(['updated_at' => Carbon::now()->subWeek()]);
        Series::factory()->for($user)->create(['updated_at' => Carbon::now()->subDay()]);
        Series::factory()->create(); // someone else's
        $this->actingAs($user);

        $this->patch(route('series.next-episode', $old));

        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->has('continueWatching', 2)
            ->where('continueWatching.0.id', $old->id)
            ->where('continueWatching.0.episode', 1)
        );
    }

    public function test_user_without_series_gets_an_empty_list()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('continueWatching', []));
    }

    public function test_friends_watching_shows_only_public_series_of_accepted_friends_latest_first()
    {
        [$me, $friend, $pending, $stranger] = User::factory(4)->create();
        Friendship::create(['requester_id' => $me->id, 'addressee_id' => $friend->id, 'accepted_at' => now()]);
        Friendship::create(['requester_id' => $pending->id, 'addressee_id' => $me->id]);

        $older = Series::factory()->for($friend)->create(['is_public' => true, 'updated_at' => Carbon::now()->subDay()]);
        $newer = Series::factory()->for($friend)->create(['is_public' => true]);
        Series::factory()->for($friend)->create(['is_public' => false]);
        Series::factory()->for($pending)->create(['is_public' => true]);
        Series::factory()->for($stranger)->create(['is_public' => true]);
        Series::factory()->for($me)->create(['is_public' => true]);

        $this->actingAs($me)->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->has('friendsWatching', 2)
            ->where('friendsWatching.0.id', $newer->id)
            ->where('friendsWatching.1.id', $older->id)
            ->where('friendsWatching.0.owner', ['id' => $friend->id, 'name' => $friend->name])
            ->has('friendsWatching.0.updated_at')
        );
    }
}
