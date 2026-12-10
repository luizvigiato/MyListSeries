<?php

namespace Tests\Feature;

use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicImageUrlTest extends TestCase
{
    use RefreshDatabase;

    /** Relative, so covers load whatever address the app is opened from (LAN IP, tunnel, domain). */
    public function test_cover_and_photo_urls_do_not_depend_on_app_url()
    {
        config(['app.url' => 'http://localhost:8000']);
        $user = User::factory()->create(['photo' => 'photos/me.webp']);
        $series = Series::factory()->for($user)->create(['cover' => 'covers/x.webp']);

        $this->assertSame('/storage/covers/x.webp', $series->cover_url);
        $this->assertSame('/storage/photos/me.webp', $user->avatar);
    }
}
