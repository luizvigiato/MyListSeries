<?php

namespace Tests\Feature;

use App\Models\Series;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_create_page_opens()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('series.create'))
            ->assertInertia(fn ($page) => $page->component('series/form'));
    }

    public function test_form_knows_which_titles_are_already_in_the_list()
    {
        $user = User::factory()->create();
        $series = Series::factory()->for($user)->create();
        Series::factory()->create(); // someone else's

        $this->actingAs($user)->get(route('series.create'))
            ->assertInertia(fn ($page) => $page->where('myTitles', [$series->title_id => $series->id]));
    }

    public function test_creating_with_only_the_name_uses_defaults()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('series.store'), ['name' => 'Frieren'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $series = $user->series()->sole();
        $this->assertSame('Frieren', $series->title->name);
        $this->assertSame([1, 0, false, null, null, null], [
            $series->season, $series->episode, $series->is_public, $series->rating, $series->cover, $series->stream,
        ]);
    }

    public function test_creating_with_every_field()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('series.store'), [
            'name' => 'Frieren',
            'stream' => 'Crunchyroll',
            'season' => 2,
            'episode' => 5,
            'rating' => 0,
            'is_public' => '1',
            'comment' => 'Slow but great.',
            'cover' => UploadedFile::fake()->image('c.jpg', 900, 1200),
        ])->assertSessionHasNoErrors();

        $series = $user->series()->sole();
        $this->assertSame([2, 5, 0, true, 'Crunchyroll', 'Slow but great.'], [
            $series->season, $series->episode, $series->rating, $series->is_public, $series->stream, $series->comment,
        ]);
        Storage::disk('public')->assertExists($series->cover);
    }

    public function test_validation()
    {
        $this->actingAs(User::factory()->create())->post(route('series.store'), [
            'name' => '',
            'season' => 0,
            'episode' => -1,
            'rating' => 6,
            'stream' => str_repeat('x', 51),
            'comment' => str_repeat('x', 2001),
        ])->assertSessionHasErrors(['name', 'season', 'episode', 'rating', 'stream', 'comment']);

        $this->post(route('series.store'), ['name' => 'X', 'rating' => -1])->assertSessionHasErrors('rating');
    }

    public function test_two_users_with_different_spellings_share_one_title()
    {
        $this->actingAs(User::factory()->create())->post(route('series.store'), ['name' => 'Attack on Titan']);
        $this->actingAs(User::factory()->create())->post(route('series.store'), ['name' => 'attack on titán ']);

        $this->assertSame(1, Title::count());
        $this->assertSame('Attack on Titan', Title::sole()->name);
        $this->assertSame(2, Series::count());
    }

    public function test_same_title_twice_for_one_user_is_refused_with_the_existing_series()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('series.store'), ['name' => 'Frieren']);
        $existing = $user->series()->sole();

        $this->post(route('series.store'), ['name' => ' FRIEREN '])
            ->assertSessionHasErrors(['name', 'existing_series' => (string) $existing->id]);

        $this->assertSame(1, Series::count());
    }

    public function test_editing_the_name_switches_the_title()
    {
        $user = User::factory()->create();
        $series = Series::factory()->for($user)->create();

        $this->actingAs($user)->put(route('series.update', $series), ['name' => 'Dandadan', 'season' => 1, 'episode' => 3])
            ->assertSessionHasNoErrors();

        $this->assertSame('Dandadan', $series->refresh()->title->name);
        $this->assertSame(3, $series->episode);
    }

    public function test_saving_the_edit_form_unchanged_is_not_a_duplicate()
    {
        $user = User::factory()->create();
        $series = Series::factory()->for($user)->create();

        $this->actingAs($user)->put(route('series.update', $series), ['name' => $series->title->name])
            ->assertSessionHasNoErrors();
    }

    public function test_other_users_get_403_on_edit_update_and_delete()
    {
        $series = Series::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('series.edit', $series))->assertForbidden();
        $this->put(route('series.update', $series), ['name' => 'Hacked'])->assertForbidden();
        $this->delete(route('series.destroy', $series))->assertForbidden();
        $this->assertNotNull($series->fresh());
    }

    public function test_changing_or_removing_the_cover_deletes_the_old_file()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('series.store'), ['name' => 'Frieren', 'cover' => UploadedFile::fake()->image('a.jpg', 600, 900)]);
        $series = $user->series()->sole();
        $first = $series->cover;

        $this->put(route('series.update', $series), ['name' => 'Frieren', 'cover' => UploadedFile::fake()->image('b.jpg', 600, 900)]);
        $second = $series->refresh()->cover;
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->put(route('series.update', $series), ['name' => 'Frieren', 'remove_cover' => '1']);
        $this->assertNull($series->refresh()->cover);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_deleting_a_series_deletes_its_cover()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('series.store'), ['name' => 'Frieren', 'cover' => UploadedFile::fake()->image('a.jpg', 600, 900)]);
        $series = $user->series()->sole();

        $this->delete(route('series.destroy', $series))->assertRedirect(route('series.index'));

        $this->assertNull($series->fresh());
        Storage::disk('public')->assertMissing($series->cover);
        $this->assertSame(1, Title::count(), 'titles are never deleted');
    }

    public function test_deleting_the_account_deletes_series_covers()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('series.store'), ['name' => 'Frieren', 'cover' => UploadedFile::fake()->image('a.jpg', 600, 900)]);
        $cover = $user->series()->sole()->cover;

        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($cover);
        $this->assertSame(0, Series::count());
    }
}
