<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SharedPropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_share_locale_and_permissions()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'en')
                ->where('auth.can', [])
            );
    }

    public function test_menu_placeholder_pages_open()
    {
        $this->actingAs(User::factory()->create());

        foreach (['series.index', 'series.create', 'friends.index', 'notes.index'] as $route) {
            $this->get(route($route))
                ->assertInertia(fn (Assert $page) => $page->component('coming-soon'));
        }
    }
}
