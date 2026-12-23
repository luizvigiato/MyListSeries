<?php

namespace Tests\Feature;

use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoverSearchTest extends TestCase
{
    use RefreshDatabase;

    private const COVER = 'https://s4.anilist.co/file/anilistcdn/media/anime/cover/large/bx154587.jpg';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function fakeAniList(): void
    {
        Http::fake([
            'graphql.anilist.co' => Http::response(['data' => ['Page' => ['media' => [
                ['id' => 1, 'title' => ['romaji' => 'Sousou no Frieren', 'english' => 'Frieren'], 'coverImage' => ['extraLarge' => self::COVER]],
                ['id' => 2, 'title' => ['romaji' => 'Evil', 'english' => null], 'coverImage' => ['extraLarge' => 'https://evil.test/x.jpg']],
            ]]]]),
            's4.anilist.co/*' => Http::response(
                (string) UploadedFile::fake()->image('c.jpg', 460, 650)->getContent(),
                200,
                ['Content-Type' => 'image/jpeg'],
            ),
        ]);
    }

    private function seriesForm(array $extra = []): array
    {
        return ['name' => 'Frieren', 'season' => 1, 'episode' => 0, ...$extra];
    }

    public function test_search_returns_anilist_covers_only_and_caches_for_a_day()
    {
        $this->fakeAniList();
        $this->actingAs(User::factory()->create());

        $this->getJson(route('covers.search', ['q' => 'Frieren']))
            ->assertOk()
            ->assertExactJson(['unavailable' => false, 'results' => [['title' => 'Frieren', 'url' => self::COVER]]]);
        $this->getJson(route('covers.search', ['q' => ' frieren ']))->assertJsonCount(1, 'results');

        Http::assertSentCount(1);
    }

    public function test_manga_type_searches_anilist_manga_with_its_own_cache()
    {
        $this->fakeAniList();
        $this->actingAs(User::factory()->create());

        $this->getJson(route('covers.search', ['q' => 'Frieren']))->assertJsonCount(1, 'results');
        $this->getJson(route('covers.search', ['q' => 'Frieren', 'type' => 'manga']))->assertJsonCount(1, 'results');

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['variables']['type'] === 'MANGA');
        Http::assertSent(fn ($request) => $request['variables']['type'] === 'ANIME');
    }

    public function test_short_query_does_not_call_anilist()
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->getJson(route('covers.search', ['q' => 'a']))
            ->assertExactJson(['unavailable' => false, 'results' => []]);
        Http::assertNothingSent();
    }

    public function test_anilist_down_gives_a_friendly_flag_and_is_not_cached()
    {
        Http::fake(['graphql.anilist.co' => Http::response('oops', 500)]);
        $this->actingAs(User::factory()->create());

        $this->getJson(route('covers.search', ['q' => 'Frieren']))
            ->assertOk()
            ->assertExactJson(['unavailable' => true, 'results' => []]);
        $this->getJson(route('covers.search', ['q' => 'Frieren']));

        Http::assertSentCount(2);
    }

    public function test_choosing_a_cover_saves_a_local_webp()
    {
        $this->fakeAniList();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('series.store'), $this->seriesForm(['cover_remote' => self::COVER]))
            ->assertSessionHasNoErrors();

        $cover = Series::sole()->cover;
        $this->assertStringStartsWith('covers/', $cover);
        $this->assertStringEndsWith('.webp', $cover);
        Storage::disk('public')->assertExists($cover);
    }

    public function test_failed_download_keeps_the_form_with_a_message()
    {
        Http::fake(['s4.anilist.co/*' => Http::response('gone', 404)]);

        $this->actingAs(User::factory()->create())
            ->post(route('series.store'), $this->seriesForm(['cover_remote' => self::COVER]))
            ->assertSessionHasErrors('cover_remote');
        $this->assertSame(0, Series::count());
    }

    public function test_an_upload_wins_over_a_chosen_cover()
    {
        $this->fakeAniList();

        $this->actingAs(User::factory()->create())->post(route('series.store'), $this->seriesForm([
            'cover' => UploadedFile::fake()->image('mine.jpg', 600, 900),
            'cover_remote' => self::COVER,
        ]))->assertSessionHasNoErrors();

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 's4.anilist.co'));
    }
}
