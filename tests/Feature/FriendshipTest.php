<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FriendshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_and_accept()
    {
        [$ana, $bia] = User::factory(2)->create();

        $this->actingAs($ana)->post(route('friends.store', $bia))->assertSessionHasNoErrors()->assertRedirect();
        $request = Friendship::sole();
        $this->assertFalse($ana->isFriendWith($bia), 'a pending request is not a friendship');

        $this->actingAs($bia)->patch(route('friends.update', $request))->assertRedirect();

        $this->assertTrue($ana->isFriendWith($bia));
        $this->assertTrue($bia->isFriendWith($ana));
        $this->assertSame([$bia->id], $ana->friendIds()->all());
    }

    public function test_only_the_addressee_accepts()
    {
        [$ana, $bia, $eve] = User::factory(3)->create();
        $request = Friendship::create(['requester_id' => $ana->id, 'addressee_id' => $bia->id]);

        $this->actingAs($ana)->patch(route('friends.update', $request))->assertForbidden();
        $this->actingAs($eve)->patch(route('friends.update', $request))->assertForbidden();
        $this->assertNull($request->fresh()->accepted_at);
    }

    public function test_decline_cancel_and_unfriend_delete_the_row_only_for_participants()
    {
        [$ana, $bia, $eve] = User::factory(3)->create();
        $request = Friendship::create(['requester_id' => $ana->id, 'addressee_id' => $bia->id]);

        $this->actingAs($eve)->delete(route('friends.destroy', $request))->assertForbidden();

        $this->actingAs($bia)->delete(route('friends.destroy', $request))->assertRedirect(); // decline
        $this->assertSame(0, Friendship::count());

        $sent = Friendship::create(['requester_id' => $ana->id, 'addressee_id' => $bia->id]);
        $this->actingAs($ana)->delete(route('friends.destroy', $sent)); // cancel
        $this->assertSame(0, Friendship::count());

        $friends = Friendship::create(['requester_id' => $ana->id, 'addressee_id' => $bia->id, 'accepted_at' => now()]);
        $this->actingAs($bia)->delete(route('friends.destroy', $friends)); // unfriend
        $this->assertFalse($ana->isFriendWith($bia));
    }

    public function test_asking_yourself_is_refused()
    {
        $ana = User::factory()->create();

        $this->actingAs($ana)->post(route('friends.store', $ana))->assertSessionHasErrors('friend');
        $this->assertSame(0, Friendship::count());
    }

    public function test_asking_twice_does_not_duplicate()
    {
        [$ana, $bia] = User::factory(2)->create();
        $this->actingAs($ana);

        $this->post(route('friends.store', $bia));
        $this->post(route('friends.store', $bia));

        $this->assertSame(1, Friendship::count());
    }

    public function test_crossed_request_becomes_an_accept()
    {
        [$ana, $bia] = User::factory(2)->create();
        $this->actingAs($ana)->post(route('friends.store', $bia));

        $this->actingAs($bia)->post(route('friends.store', $ana));

        $this->assertSame(1, Friendship::count());
        $this->assertTrue($ana->isFriendWith($bia));
    }

    public function test_page_lists_friends_and_requests()
    {
        [$me, $friend, $asksMe, $iAsked] = User::factory(4)->create();
        Friendship::create(['requester_id' => $me->id, 'addressee_id' => $friend->id, 'accepted_at' => now()]);
        Friendship::create(['requester_id' => $asksMe->id, 'addressee_id' => $me->id]);
        Friendship::create(['requester_id' => $me->id, 'addressee_id' => $iAsked->id]);

        $this->actingAs($me)->get(route('friends.index'))
            ->assertInertia(fn ($page) => $page
                ->component('friends/index')
                ->where('friends.0.user.id', $friend->id)
                ->where('incoming.0.user.id', $asksMe->id)
                ->where('outgoing.0.user.id', $iAsked->id)
                ->missing('friends.0.user.email')
            );
    }
}
