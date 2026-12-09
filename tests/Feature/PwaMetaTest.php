<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaMetaTest extends TestCase
{
    public function test_pages_link_the_manifest_and_mobile_metas()
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<link rel="manifest" href="/build/manifest.webmanifest">', false)
            ->assertSee('rel="apple-touch-icon"', false)
            ->assertSee('viewport-fit=cover', false)
            ->assertSee('name="apple-mobile-web-app-capable" content="yes"', false);
    }
}
