<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\Series;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FriendRatingTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private Title $title;

    private Series $mine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create();
        $this->title = Title::findOrCreateByName('Frieren');
        $this->mine = Series::factory()->for($this->me)->create(['title_id' => $this->title->id, 'rating' => 1]);
    }

    private function friend(): User
    {
        $friend = User::factory()->create();
        Friendship::create(['requester_id' => $this->me->id, 'addressee_id' => $friend->id, 'accepted_at' => now()]);

        return $friend;
    }

    private function watch(User $user, array $attributes): Series
    {
        return Series::factory()->for($user)->create(['title_id' => $this->title->id, 'is_public' => true, ...$attributes]);
    }

    public function test_average_is_me_plus_public_rated_series_of_accepted_friends()
    {
        $this->watch($this->friend(), ['rating' => 5]);
        $this->watch($this->friend(), ['rating' => 0]); // 0 is a rating
        $this->watch($this->friend(), ['rating' => null]); // not rated: listed, not averaged
        $this->watch($this->friend(), ['rating' => 1, 'is_public' => false]); // private
        $pending = User::factory()->create();
        Friendship::create(['requester_id' => $pending->id, 'addressee_id' => $this->me->id]);
        $this->watch($pending, ['rating' => 1]); // pending request
        $this->watch(User::factory()->create(), ['rating' => 1]); // stranger
        Series::factory()->for($this->friend())->create(['is_public' => true, 'rating' => 1]); // other title

        // Mine (1, private) + friends 5 and 0 → 2 (JSON drops the ".0"); the others stay out.
        $expected = ['average' => 2, 'count' => 2, 'includes_me' => true];

        $this->actingAs($this->me)->get(route('series.show', $this->mine))
            ->assertInertia(fn ($page) => $page
                ->where('friendsRating', $expected)
                ->has('friendsActivity', 3)
            );

        $this->get(route('series.index'))
            ->assertInertia(fn ($page) => $page->where('series.0.friends_rating', $expected));
    }

    public function test_without_my_rating_the_average_is_friends_only()
    {
        $this->mine->update(['rating' => null]);
        $this->watch($this->friend(), ['rating' => 2]);
        $this->watch($this->friend(), ['rating' => 3]);

        $this->actingAs($this->me)->get(route('series.show', $this->mine))
            ->assertInertia(fn ($page) => $page->where('friendsRating', ['average' => 2.5, 'count' => 2, 'includes_me' => false]));
    }

    public function test_reported_case_two_accounts_rating_2_and_3_give_2_5()
    {
        $this->mine->update(['rating' => 3]);
        $this->watch($this->friend(), ['rating' => 2]);

        $this->actingAs($this->me)->get(route('series.show', $this->mine))
            ->assertInertia(fn ($page) => $page->where('friendsRating.average', 2.5));
    }

    public function test_activity_shows_progress_and_comment_but_never_private_series()
    {
        $friend = $this->friend();
        $this->watch($friend, ['rating' => 4, 'season' => 2, 'episode' => 3, 'comment' => 'Loved it']);
        $this->watch($this->friend(), ['comment' => 'Secret', 'is_public' => false]);

        $this->actingAs($this->me)->get(route('series.show', $this->mine))
            ->assertInertia(fn ($page) => $page
                ->has('friendsActivity', 1)
                ->where('friendsActivity.0.user.id', $friend->id)
                ->where('friendsActivity.0.rating', 4)
                ->where('friendsActivity.0.season', 2)
                ->where('friendsActivity.0.episode', 3)
                ->where('friendsActivity.0.comment', 'Loved it')
                ->missing('friendsActivity.0.user.email')
            );
    }

    public function test_only_my_rating_gives_null()
    {
        $this->watch($this->friend(), ['rating' => null]);

        $this->actingAs($this->me)->get(route('series.show', $this->mine))
            ->assertInertia(fn ($page) => $page->where('friendsRating', null));
    }

    public function test_my_list_runs_the_same_number_of_queries_for_1_or_20_series()
    {
        $friend = $this->friend();
        $this->actingAs($this->me);

        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('series.index'))->assertOk();

            return count(DB::getQueryLog());
        };

        $one = $count();

        foreach (range(1, 19) as $n) {
            $title = Title::findOrCreateByName("Show $n");
            Series::factory()->for($this->me)->create(['title_id' => $title->id]);
            Series::factory()->for($friend)->create(['title_id' => $title->id, 'is_public' => true, 'rating' => 3]);
        }

        $this->assertSame($one, $count());
    }
}
