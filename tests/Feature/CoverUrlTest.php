<?php

namespace Tests\Feature;

use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** A pasted image link as the cover; the server downloads it (SSRF-safe). */
class CoverUrlTest extends TestCase
{
    use RefreshDatabase;

    // A public IP literal: no DNS lookup needed in tests.
    private const URL = 'https://93.184.216.34/posters/frieren.jpg';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
    }

    private function save(string $url)
    {
        return $this->post(route('series.store'), ['name' => 'Frieren', 'cover_remote' => $url]);
    }

    private function image(int $width = 460, int $height = 650): string
    {
        return (string) UploadedFile::fake()->image('c.jpg', $width, $height)->getContent();
    }

    public function test_a_public_image_link_becomes_a_local_webp_cover()
    {
        Http::fake(['93.184.216.34/*' => Http::response($this->image(), 200, ['Content-Type' => 'image/jpeg'])]);

        $this->save(self::URL)->assertSessionHasNoErrors();

        $cover = Series::sole()->cover;
        $this->assertStringEndsWith('.webp', $cover);
        Storage::disk('public')->assertExists($cover);
    }

    public function test_internal_and_non_web_addresses_are_refused_without_a_request()
    {
        Http::fake();

        foreach ([
            'http://127.0.0.1/x.jpg',
            'http://localhost/x.jpg',
            'http://169.254.169.254/latest/meta-data/', // cloud metadata (Oracle, AWS...)
            'http://10.0.0.5/x.jpg',
            'http://192.168.1.10/x.jpg',
            'http://172.16.0.1/x.jpg',
            'http://100.64.0.1/x.jpg', // carrier-grade NAT
            'http://0.0.0.0/x.jpg',
            'http://[::1]/x.jpg',
            'http://93.184.216.34:5432/x.jpg', // only ports 80 and 443
            'file:///etc/passwd',
            'ftp://93.184.216.34/x.jpg',
            'not a url',
        ] as $url) {
            $this->save($url)->assertSessionHasErrors('cover_remote');
        }

        Http::assertNothingSent();
        $this->assertSame(0, Series::count());
    }

    public function test_a_redirect_to_an_internal_address_is_refused_before_following_it()
    {
        Http::fake(['93.184.216.34/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/'])]);

        $this->save(self::URL)->assertSessionHasErrors('cover_remote');
        Http::assertSentCount(1);
    }

    public function test_a_redirect_to_a_public_address_is_followed()
    {
        Http::fake([
            'http://93.184.216.34/*' => Http::response('', 301, ['Location' => self::URL]), // http → https
            'https://93.184.216.34/*' => Http::response($this->image(), 200, ['Content-Type' => 'image/jpeg']),
        ]);
        $this->save('http://93.184.216.34/posters/frieren.jpg')->assertSessionHasNoErrors();
        $this->assertNotNull(Series::sole()->cover);
    }

    public function test_a_redirect_loop_stops_after_three_hops()
    {
        Http::fake(['93.184.216.34/*' => fn () => Http::response('', 302, ['Location' => '/again'])]);

        $this->save(self::URL)->assertSessionHasErrors('cover_remote');
        Http::assertSentCount(4);
    }

    public function test_not_an_image_too_big_or_too_large_is_refused()
    {
        foreach ([
            Http::response('<html>hi</html>', 200, ['Content-Type' => 'text/html']),
            Http::response(str_repeat('x', 5 * 1024 * 1024 + 1), 200, ['Content-Type' => 'image/jpeg']),
            Http::response($this->image(6001, 100), 200, ['Content-Type' => 'image/jpeg']),
        ] as $response) {
            Http::fake(['93.184.216.34/*' => $response]);
            $this->save(self::URL)->assertSessionHasErrors('cover_remote');
        }

        $this->assertSame(0, Series::count());
    }

    public function test_editing_with_a_link_replaces_the_old_cover()
    {
        // A closure: each request gets a fresh body (a shared stream is empty after the first read).
        Http::fake(['93.184.216.34/*' => fn () => Http::response($this->image(), 200, ['Content-Type' => 'image/jpeg'])]);
        $this->save(self::URL);
        $series = Series::sole();
        $old = $series->cover;

        $this->put(route('series.update', $series), ['name' => 'Frieren', 'cover_remote' => self::URL])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($series->fresh()->cover);
    }
}
