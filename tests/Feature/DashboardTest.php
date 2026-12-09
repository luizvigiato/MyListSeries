<?php

namespace Tests\Feature;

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
}
