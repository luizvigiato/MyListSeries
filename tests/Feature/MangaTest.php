<?php

namespace Tests\Feature;

use App\Models\Manga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MangaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_index_lists_only_my_mangas_unfinished_first()
    {
        $user = User::factory()->create();
        $finished = Manga::factory()->for($user)->create(['finished_at' => now(), 'updated_at' => now()]);
        $old = Manga::factory()->for($user)->create(['updated_at' => now()->subDay()]);
        $recent = Manga::factory()->for($user)->create(['updated_at' => now()->subHour()]);
        Manga::factory()->create(); // someone else's

        $this->actingAs($user)->get(route('mangas.index'))
            ->assertInertia(fn ($page) => $page->component('mangas/index')
                ->where('mangas.0.id', $recent->id)
                ->where('mangas.1.id', $old->id)
                ->where('mangas.2.id', $finished->id)
                ->where('mangas.2.finished', true)
                ->has('mangas', 3));
    }

    public function test_create_and_edit_pages_open()
    {
        $user = User::factory()->create();
        $manga = Manga::factory()->for($user)->create(['comment' => 'Good']);

        $this->actingAs($user)->get(route('mangas.create'))
            ->assertInertia(fn ($page) => $page->component('mangas/form')->where('manga', null));
        $this->get(route('mangas.edit', $manga))
            ->assertInertia(fn ($page) => $page->component('mangas/form')
                ->where('manga.id', $manga->id)
                ->where('manga.comment', 'Good'));
    }

    public function test_creating_with_every_field()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('mangas.store'), [
            'name' => 'One Piece',
            'chapter' => 1100,
            'reading_url' => 'https://www.mangadex.org/chapter/1',
            'rating' => 5,
            'comment' => 'Peak.',
            'cover' => UploadedFile::fake()->image('c.jpg', 900, 1200),
        ])->assertSessionHasNoErrors()->assertRedirect(route('mangas.index'));

        $manga = $user->mangas()->sole();
        $this->assertSame(['One Piece', 1100, 'mangadex.org', 5, 'Peak.'], [
            $manga->name, $manga->chapter, $manga->source, $manga->rating, $manga->comment,
        ]);
        Storage::disk('public')->assertExists($manga->cover);
    }

    public function test_given_source_is_kept()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('mangas.store'), [
            'name' => 'Berserk', 'chapter' => 3, 'reading_url' => 'https://www.mangadex.org/x', 'source' => 'MangaDex',
        ])->assertSessionHasNoErrors();

        $this->assertSame('MangaDex', $user->mangas()->sole()->source);
    }

    public function test_validation()
    {
        $this->actingAs(User::factory()->create())->post(route('mangas.store'), [
            'name' => '',
            'chapter' => -1,
            'rating' => 6,
            'source' => str_repeat('x', 51),
            'comment' => str_repeat('x', 2001),
        ])->assertSessionHasErrors(['name', 'chapter', 'rating', 'source', 'comment']);

        $this->post(route('mangas.store'), ['name' => 'X', 'chapter' => 'abc', 'rating' => 0])->assertSessionHasErrors(['chapter', 'rating']);
        $this->post(route('mangas.store'), ['name' => 'X', 'chapter' => 1, 'reading_url' => 'javascript:alert(1)'])->assertSessionHasErrors('reading_url');
        $this->post(route('mangas.store'), ['name' => 'X', 'chapter' => 1, 'reading_url' => 'ftp://example.com/a'])->assertSessionHasErrors('reading_url');
        $this->assertSame(0, Manga::count());
    }

    public function test_changing_or_removing_the_cover_deletes_the_old_file()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('mangas.store'), ['name' => 'Vagabond', 'chapter' => 1, 'cover' => UploadedFile::fake()->image('a.jpg', 600, 900)]);
        $manga = $user->mangas()->sole();
        $first = $manga->cover;

        $this->put(route('mangas.update', $manga), ['name' => 'Vagabond', 'chapter' => 2, 'cover' => UploadedFile::fake()->image('b.jpg', 600, 900)])
            ->assertSessionHasNoErrors();
        $second = $manga->refresh()->cover;
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
        $this->assertSame(2, $manga->chapter);

        $this->put(route('mangas.update', $manga), ['name' => 'Vagabond', 'chapter' => 2, 'remove_cover' => '1']);
        Storage::disk('public')->assertMissing($second);
        $this->assertNull($manga->refresh()->cover);
    }

    public function test_next_chapter_and_finished()
    {
        $user = User::factory()->create();
        $manga = Manga::factory()->for($user)->create(['chapter' => 7, 'finished_at' => now()]);
        $this->actingAs($user);

        $this->patch(route('mangas.next-chapter', $manga))->assertRedirect();
        $this->assertSame(8, $manga->refresh()->chapter);
        $this->assertNull($manga->finished_at);

        $this->patch(route('mangas.finished', $manga), ['finished' => true]);
        $this->assertNotNull($manga->refresh()->finished_at);
        $this->patch(route('mangas.finished', $manga), ['finished' => false]);
        $this->assertNull($manga->refresh()->finished_at);
    }

    public function test_other_users_get_403()
    {
        $manga = Manga::factory()->create(['chapter' => 1]);
        $this->actingAs(User::factory()->create());

        $this->get(route('mangas.edit', $manga))->assertForbidden();
        $this->put(route('mangas.update', $manga), ['name' => 'Hacked', 'chapter' => 1])->assertForbidden();
        $this->patch(route('mangas.next-chapter', $manga))->assertForbidden();
        $this->patch(route('mangas.finished', $manga), ['finished' => true])->assertForbidden();
        $this->delete(route('mangas.destroy', $manga))->assertForbidden();
        $this->assertSame(1, $manga->fresh()->chapter);
    }

    public function test_destroy_deletes_the_cover_file()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('mangas.store'), ['name' => 'Vagabond', 'chapter' => 1, 'cover' => UploadedFile::fake()->image('a.jpg', 600, 900)]);
        $manga = $user->mangas()->sole();

        $this->delete(route('mangas.destroy', $manga))->assertRedirect(route('mangas.index'));

        $this->assertNull($manga->fresh());
        Storage::disk('public')->assertMissing($manga->cover);
    }
}
