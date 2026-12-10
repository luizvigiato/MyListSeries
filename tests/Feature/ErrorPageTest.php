<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_shows_the_app_error_page_even_for_guests()
    {
        $this->get('/does-not-exist', ['Accept-Language' => 'pt-BR,pt;q=0.9'])
            ->assertNotFound()
            ->assertInertia(fn ($page) => $page
                ->component('error')
                ->where('status', 404)
                ->where('locale', 'pt_BR'));
    }

    public function test_a_hidden_profile_is_a_404_page_in_the_user_language()
    {
        [$me, $stranger] = User::factory(2)->create();
        $me->update(['locale' => 'pt_BR']);

        $this->actingAs($me)->get(route('friends.show', $stranger))
            ->assertNotFound()
            ->assertInertia(fn ($page) => $page->component('error')->where('status', 404)->where('locale', 'pt_BR'));
    }

    public function test_forbidden_uses_the_error_page()
    {
        Route::middleware('web')->get('/_test/forbidden', fn () => abort(403));

        $this->get('/_test/forbidden')
            ->assertForbidden()
            ->assertInertia(fn ($page) => $page->component('error')->where('status', 403));
    }

    public function test_server_errors_use_the_error_page_only_without_debug()
    {
        Route::middleware('web')->get('/_test/boom', fn () => throw new \RuntimeException('secret internal detail'));

        config(['app.debug' => false]);
        $this->get('/_test/boom')
            ->assertStatus(500)
            ->assertInertia(fn ($page) => $page->component('error')->where('status', 500))
            ->assertDontSee('secret internal detail');

        config(['app.debug' => true]);
        $this->get('/_test/boom')->assertStatus(500)->assertDontSee('"component":"error"', false);
    }

    public function test_json_requests_still_get_json()
    {
        $this->getJson('/does-not-exist')->assertNotFound()->assertJsonStructure(['message']);
    }
}
