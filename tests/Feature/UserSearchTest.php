<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSearchTest extends TestCase
{
    use RefreshDatabase;

    private function search(User $as, string $q)
    {
        return $this->actingAs($as)->get(route('friends.index', ['q' => $q]));
    }

    public function test_less_than_three_letters_returns_nothing()
    {
        User::factory()->create(['name' => 'Maria Souza']);

        $this->search(User::factory()->create(), 'ma')->assertInertia(fn ($page) => $page->where('results', []));
    }

    public function test_finds_by_name_ignoring_case_and_by_exact_email_without_leaking_contacts()
    {
        $maria = User::factory()->create(['name' => 'Maria Souza', 'email' => 'maria@example.com', 'phone' => '+5511999999999']);
        User::factory()->create(['email' => 'other-maria@example.com', 'name' => 'Zé']);

        $this->search(User::factory()->create(), 'SOUZA')
            ->assertInertia(fn ($page) => $page
                ->has('results', 1)
                ->has('results.0', fn ($result) => $result
                    ->where('id', $maria->id)
                    ->where('name', 'Maria Souza')
                    ->where('status', 'none')
                    ->where('friendship_id', null)
                    ->has('avatar')
                    ->missing('email')
                    ->missing('phone')
                )
            );

        $this->search(User::factory()->create(), 'Maria@Example.com')
            ->assertInertia(fn ($page) => $page->has('results', 1)->where('results.0.id', $maria->id));
    }

    public function test_never_lists_yourself_and_caps_at_ten()
    {
        $me = User::factory()->create(['name' => 'Joao Me']);
        User::factory(12)->sequence(fn ($s) => ['name' => "Joao {$s->index}"])->create();

        $this->search($me, 'joao')->assertInertia(fn ($page) => $page
            ->has('results', 10)
            ->where('results', fn ($results) => collect($results)->doesntContain('id', $me->id))
        );
    }

    public function test_result_shows_the_relationship_status()
    {
        [$me, $friend, $pending] = User::factory(3)->sequence(['name' => 'Me'], ['name' => 'Carla Friend'], ['name' => 'Carla Pending'])->create();
        Friendship::create(['requester_id' => $me->id, 'addressee_id' => $friend->id, 'accepted_at' => now()]);
        Friendship::create(['requester_id' => $pending->id, 'addressee_id' => $me->id]);

        $this->search($me, 'carla')->assertInertia(fn ($page) => $page
            ->where('results.0.status', 'friend')
            ->where('results.1.status', 'incoming')
        );
    }
}
