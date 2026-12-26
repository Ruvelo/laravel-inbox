<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Ruvelo\Inbox\Tests\TestCase;

class ThrottleTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('inbox.throttle', '3,1');
    }

    public function test_the_routes_are_rate_limited_when_set(): void
    {
        $this->assertContains('throttle:3,1', Route::getRoutes()->getByName('inbox.count')?->gatherMiddleware() ?? []);
        $this->assertContains('throttle:3,1', Route::getRoutes()->getByName('inbox.api.index')?->gatherMiddleware() ?? []);

        $this->actingAs($this->user());

        foreach (range(1, 3) as $i) {
            $this->getJson('/inbox/count')->assertOk();
        }

        $this->getJson('/inbox/count')->assertStatus(429);
    }
}
