<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Ruvelo\Inbox\Models\Preference;
use Ruvelo\Inbox\Tests\TestCase;

class ConfigurationTest extends TestCase
{
    /**
     * Other prefixes mean other tables: on a real database, migrate afresh
     * for these tests, and again for the tests after them.
     */
    protected function setUp(): void
    {
        RefreshDatabaseState::$migrated = false;

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        RefreshDatabaseState::$migrated = false;
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('inbox.api.enabled', false);
        $app['config']->set('inbox.path', 'account/notifications');
        $app['config']->set('inbox.table_prefix', 'app_inbox_');
    }

    public function test_the_api_can_be_turned_off(): void
    {
        $this->assertFalse(Route::has('inbox.api.index'));
        $this->assertTrue(Route::has('inbox.index'));
    }

    public function test_the_path_and_table_prefix_are_configurable(): void
    {
        $this->assertSame(url('account/notifications'), route('inbox.index'));
        $this->assertSame('app_inbox_preferences', Preference::tableName());
        $this->assertTrue(Schema::hasTable('app_inbox_preferences'));

        $this->actingAs($this->user())->get('/account/notifications')->assertOk();
    }

    public function test_no_rate_limit_by_default(): void
    {
        $middleware = Route::getRoutes()->getByName('inbox.count')?->gatherMiddleware() ?? [];

        $this->assertSame([], array_values(array_filter($middleware, fn ($m): bool => is_string($m) && str_starts_with($m, 'throttle'))));
    }
}
