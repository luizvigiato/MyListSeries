<?php

namespace Tests\Feature;

use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeriesShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_the_series_page()
    {
        $series = Series::factory()->create(['comment' => 'Great.', 'rating' => 4]);

        $this->actingAs($series->user)->get(route('series.show', $series))
            ->assertInertia(fn ($page) => $page
                ->component('series/show')
                ->where('series.id', $series->id)
                ->where('series.name', $series->title->name)
                ->where('series.comment', 'Great.')
                ->where('canEdit', true)
            );
    }

    public function test_someone_elses_series_is_not_found_even_if_public()
    {
        // Public series open to accepted friends only; friendships arrive in phase 4.
        $private = Series::factory()->create();
        $public = Series::factory()->create(['is_public' => true]);
        $this->actingAs(User::factory()->create());

        $this->get(route('series.show', $private))->assertNotFound();
        $this->get(route('series.show', $public))->assertNotFound();
    }

    public function test_owner_updates_rating_and_comment_in_place()
    {
        $series = Series::factory()->create(['episode' => 7]);

        $this->actingAs($series->user)
            ->patch(route('series.review', $series), ['rating' => 0, 'comment' => 'Not for me.'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $series->refresh();
        $this->assertSame([0, 'Not for me.', 7], [$series->rating, $series->comment, $series->episode]);

        $this->patch(route('series.review', $series), ['rating' => null, 'comment' => ''])->assertSessionHasNoErrors();
        $this->assertSame([null, null], [$series->fresh()->rating, $series->fresh()->comment]);
    }

    public function test_review_validation_and_ownership()
    {
        $series = Series::factory()->create();

        $this->actingAs($series->user)
            ->patch(route('series.review', $series), ['comment' => str_repeat('x', 2001), 'rating' => 6])
            ->assertSessionHasErrors(['comment', 'rating']);

        $this->actingAs(User::factory()->create())
            ->patch(route('series.review', $series), ['comment' => 'Hacked'])
            ->assertForbidden();
    }
}
