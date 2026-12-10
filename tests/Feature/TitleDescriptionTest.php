<?php

namespace Tests\Feature;

use App\Jobs\FetchTitleDescription;
use App\Models\Series;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TitleDescriptionTest extends TestCase
{
    use RefreshDatabase;

    private function anilist(?string $description): array
    {
        return ['graphql.anilist.co' => Http::response(['data' => ['Page' => ['media' => $description === null ? [] : [['description' => $description]]]]])];
    }

    private function tmdbSearch(?string $overview, int $id = 7): array
    {
        return ['results' => $overview === null ? [] : [['id' => $id, 'overview' => $overview]]];
    }

    private function lookUp(Title $title): Title
    {
        (new FetchTitleDescription($title))->handle();

        return $title->fresh();
    }

    public function test_adding_a_series_queues_the_lookup_once_per_title()
    {
        [$me, $other] = User::factory(2)->create();

        $this->actingAs($me)->post(route('series.store'), ['name' => 'Frieren'])->assertSessionHasNoErrors();
        Queue::assertPushed(FetchTitleDescription::class, 1);

        // Already looked up: a second user adding it queues nothing new.
        Title::sole()->forceFill(['description' => 'An elf mage.', 'description_checked_at' => now()])->save();
        $this->actingAs($other)->post(route('series.store'), ['name' => 'frieren'])->assertSessionHasNoErrors();
        Queue::assertPushed(FetchTitleDescription::class, 1);
    }

    public function test_without_a_tmdb_key_anilist_is_used_and_html_is_stripped()
    {
        config(['services.tmdb.key' => null]);
        Http::fake($this->anilist('An elf mage<br><br>outlives her party. <i>(Source: Crunchyroll)</i> &amp; more'));

        $title = $this->lookUp(Title::findOrCreateByName('Frieren'));

        $this->assertSame("An elf mage\n\noutlives her party. (Source: Crunchyroll) & more", $title->description);
        $this->assertSame('anilist', $title->description_source);
        $this->assertNotNull($title->description_checked_at);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'themoviedb'));
    }

    public function test_tmdb_in_portuguese_comes_first()
    {
        config(['services.tmdb.key' => 'key']);
        Http::fake(['api.themoviedb.org/3/search/tv*' => Http::response($this->tmdbSearch('Uma maga elfa.'))]);

        $title = $this->lookUp(Title::findOrCreateByName('Frieren'));
        $this->assertSame('Uma maga elfa.', $title->description);
        $this->assertSame('tmdb', $title->description_source);
        Http::assertSent(fn ($request) => $request['language'] === 'pt-BR' && $request['api_key'] === 'key');
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'anilist'));
    }

    public function test_the_tmdb_read_access_token_goes_in_a_bearer_header()
    {
        config(['services.tmdb.key' => 'eyJhbGciOiJIUzI1NiJ9.token']);
        Http::fake(['api.themoviedb.org/3/search/tv*' => Http::response($this->tmdbSearch('Uma maga elfa.'))]);

        $this->assertSame('Uma maga elfa.', $this->lookUp(Title::findOrCreateByName('Frieren'))->description);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer eyJhbGciOiJIUzI1NiJ9.token')
            && ! isset($request['api_key']));
    }

    public function test_without_portuguese_text_tmdb_english_is_used()
    {
        config(['services.tmdb.key' => 'key']);
        Http::fake([
            'api.themoviedb.org/3/search/tv*' => Http::response($this->tmdbSearch('')),
            'api.themoviedb.org/3/tv/7*' => Http::response(['overview' => 'An elf mage.']),
        ]);
        $this->assertSame('An elf mage.', $this->lookUp(Title::findOrCreateByName('Frieren'))->description);
    }

    public function test_tmdb_without_a_match_falls_back_to_anilist()
    {
        config(['services.tmdb.key' => 'key']);
        Http::fake([
            'api.themoviedb.org/*' => Http::response($this->tmdbSearch(null)),
            ...$this->anilist('From AniList.'),
        ]);
        $this->assertSame('From AniList.', $this->lookUp(Title::findOrCreateByName('Other'))->description);
    }

    public function test_nothing_found_is_remembered_so_it_is_not_searched_again()
    {
        config(['services.tmdb.key' => null]);
        Http::fake($this->anilist(null));

        $title = $this->lookUp(Title::findOrCreateByName('My homemade show'));

        $this->assertNull($title->description);
        $this->assertNull($title->description_source);
        $this->assertNotNull($title->description_checked_at);

        $me = User::factory()->create();
        $this->actingAs($me)->post(route('series.store'), ['name' => 'My homemade show']);
        Queue::assertNotPushed(FetchTitleDescription::class);
    }

    public function test_an_outage_fails_the_attempt_so_the_queue_retries()
    {
        config(['services.tmdb.key' => null]);
        Http::fake(['graphql.anilist.co' => Http::response('down', 503)]);
        $title = Title::findOrCreateByName('Frieren');

        try {
            $this->lookUp($title);
            $this->fail('Expected the job to throw');
        } catch (RequestException) {
        }

        $this->assertNull($title->fresh()->description_checked_at);
        $job = new FetchTitleDescription($title);
        $this->assertSame(3, $job->tries);
    }

    public function test_opening_a_series_whose_title_was_never_looked_up_queues_it()
    {
        $me = User::factory()->create();
        $old = Series::factory()->for($me)->create(); // e.g. added before synopses existed

        $this->actingAs($me)->get(route('series.show', $old))->assertOk();
        Queue::assertPushed(FetchTitleDescription::class, fn ($job) => $job->title->is($old->title));

        $old->title->forceFill(['description_checked_at' => now()])->save();
        $this->get(route('series.show', $old))->assertOk();
        Queue::assertPushed(FetchTitleDescription::class, 1);
    }

    public function test_series_page_shows_the_title_description()
    {
        $me = User::factory()->create();
        $title = Title::findOrCreateByName('Frieren');
        $title->forceFill(['description' => 'An elf mage.', 'description_source' => 'tmdb', 'description_checked_at' => now()])->save();
        $series = Series::factory()->for($me)->create(['title_id' => $title->id]);

        $this->actingAs($me)->get(route('series.show', $series))
            ->assertInertia(fn ($page) => $page->where('series.description', 'An elf mage.')->where('series.description_source', 'tmdb'));
    }
}
