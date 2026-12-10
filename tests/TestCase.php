<?php

namespace Tests;

use App\Jobs\FetchTitleDescription;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests never reach the internet: every HTTP call must be faked.
        Http::preventStrayRequests();
        // The queue is "sync" in tests; keep the synopsis lookup out of unrelated tests.
        Queue::fake([FetchTitleDescription::class]);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
