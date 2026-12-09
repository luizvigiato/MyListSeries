<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\Series;
use App\Models\User;
use App\Support\ImageStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeriesCopyTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private User $friend;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        [$this->me, $this->friend] = User::factory(2)->create();
        Friendship::create(['requester_id' => $this->me->id, 'addressee_id' => $this->friend->id, 'accepted_at' => now()]);
    }

    private function friendSeries(array $attributes = []): Series
    {
        return Series::factory()->for($this->friend)->create([
            'is_public' => true,
            'stream' => 'Netflix',
            'season' => 3,
            'episode' => 7,
            'rating' => 5,
            'cover' => app(ImageStore::class)->store(UploadedFile::fake()->image('c.jpg', 600, 900), ImageStore::COVER),
            ...$attributes,
        ]);
    }

    public function test_form_is_prefilled_from_a_visible_series()
    {
        $source = $this->friendSeries();

        $this->actingAs($this->me)->get(route('series.create', ['copy_from' => $source->id]))
            ->assertInertia(fn ($page) => $page
                ->where('copyFrom.id', $source->id)
                ->where('copyFrom.name', $source->title->name)
                ->where('copyFrom.stream', 'Netflix')
                ->where('copyFrom.cover_url', $source->cover_url)
            );
    }

    public function test_series_that_is_not_visible_cannot_be_copied()
    {
        $private = $this->friendSeries(['is_public' => false]);

        $this->actingAs($this->me)->get(route('series.create', ['copy_from' => $private->id]))->assertNotFound();
    }

    public function test_copy_gets_its_own_cover_file_and_starts_from_scratch()
    {
        $source = $this->friendSeries();

        $this->actingAs($this->me)->post(route('series.store'), [
            'name' => $source->title->name,
            'stream' => 'Netflix',
            'copy_from' => $source->id,
        ])->assertSessionHasNoErrors();

        $copy = $this->me->series()->sole();
        $this->assertSame($source->title_id, $copy->title_id);
        $this->assertSame([1, 0, null, false], [$copy->season, $copy->episode, $copy->rating, $copy->is_public]);
        $this->assertNotSame($source->cover, $copy->cover);
        Storage::disk('public')->assertExists($copy->cover);

        // The friend deletes theirs: my cover stays.
        $this->actingAs($this->friend)->delete(route('series.destroy', $source));
        Storage::disk('public')->assertExists($copy->cover);
    }

    public function test_uploaded_cover_wins_over_the_copy()
    {
        $source = $this->friendSeries();

        $this->actingAs($this->me)->post(route('series.store'), [
            'name' => $source->title->name,
            'copy_from' => $source->id,
            'cover' => UploadedFile::fake()->image('mine.jpg', 600, 900),
        ]);

        $this->assertSame(2, count(Storage::disk('public')->files('covers')));
    }

    public function test_copy_from_a_series_that_is_not_visible_is_ignored_on_save()
    {
        $private = $this->friendSeries(['is_public' => false]);

        $this->actingAs($this->me)->post(route('series.store'), ['name' => 'Something', 'copy_from' => $private->id])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->me->series()->sole()->cover);
    }
}
