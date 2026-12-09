<?php

namespace Tests\Feature;

use Tests\TestCase;

class TrustProxiesTest extends TestCase
{
    public function test_urls_are_https_behind_the_tunnel()
    {
        $this->get('/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'abc.trycloudflare.com'])
            ->assertOk()
            ->assertSee('https://abc.trycloudflare.com/build/assets/', false)
            ->assertDontSee('http://abc.trycloudflare.com', false);
    }
}
