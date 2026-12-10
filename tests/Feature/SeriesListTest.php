<?php

namespace Tests\Feature;

use App\Models\Series;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SeriesListTest extends TestCase
{
    use RefreshDatabase;

    private function seriesFor(User $user, string $name, array $attributes = []): Series
    {
        return Series::factory()->for($user)->create([
            'title_id' => Title::findOrCreateByName($name)->id,
            ...$attributes,
        ]);
    }

    public function test_lists_only_my_series_most_recently_watched_first()
    {
        $user = User::factory()->create();
        $this->seriesFor($user, 'Older', ['updated_at' => Carbon::now()->subDay()]);
        $this->seriesFor($user, 'Newer');
        $this->seriesFor(User::factory()->create(), 'Not mine');

        $this->actingAs($user)->get(route('series.index'))
            ->assertInertia(fn ($page) => $page
                ->component('series/index')
                ->has('series', 2)
                ->where('series.0.name', 'Newer')
                ->where('series.1.name', 'Older')
                ->has('series.0', fn ($card) => $card
                    ->hasAll(['id', 'name', 'stream', 'season', 'episode', 'rating', 'is_public', 'cover_url', 'friends_rating', 'finished'])
                )
            );
    }

    public function test_filters_by_name_ignoring_accents_and_by_stream()
    {
        $user = User::factory()->create();
        $this->seriesFor($user, 'Pokémon', ['stream' => 'Netflix']);
        $this->seriesFor($user, 'Frieren', ['stream' => 'Crunchyroll']);
        $this->actingAs($user);

        $this->get(route('series.index', ['q' => 'pokemon']))
            ->assertInertia(fn ($page) => $page
                ->has('series', 1)
                ->where('series.0.name', 'Pokémon')
                ->where('filters.q', 'pokemon')
            );

        $this->get(route('series.index', ['stream' => 'Crunchyroll']))
            ->assertInertia(fn ($page) => $page
                ->has('series', 1)
                ->where('series.0.name', 'Frieren')
                ->where('streams', ['Crunchyroll', 'Netflix'])
            );
    }

    public function test_next_episode_adds_one_and_marks_it_as_watched_now()
    {
        $user = User::factory()->create();
        $series = $this->seriesFor($user, 'Frieren', ['season' => 2, 'episode' => 4, 'updated_at' => Carbon::now()->subWeek()]);

        $this->actingAs($user)->patch(route('series.next-episode', $series))->assertRedirect();

        $series->refresh();
        $this->assertSame([2, 5], [$series->season, $series->episode]);
        $this->assertTrue($series->updated_at->isToday());
    }

    public function test_next_season_adds_one_and_goes_back_to_episode_one()
    {
        $user = User::factory()->create();
        $series = $this->seriesFor($user, 'Frieren', ['season' => 1, 'episode' => 28]);

        $this->actingAs($user)->patch(route('series.next-season', $series))->assertRedirect();

        $series->refresh();
        $this->assertSame([2, 1], [$series->season, $series->episode]);
    }

    public function test_quick_actions_on_someone_elses_series_are_forbidden()
    {
        $series = $this->seriesFor(User::factory()->create(), 'Frieren');
        $this->actingAs(User::factory()->create());

        $this->patch(route('series.next-episode', $series))->assertForbidden();
        $this->patch(route('series.next-season', $series))->assertForbidden();
        $this->assertSame([1, 0], [$series->fresh()->season, $series->fresh()->episode]);
    }
}
