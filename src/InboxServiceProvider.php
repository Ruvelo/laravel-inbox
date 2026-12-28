<?php

declare(strict_types=1);

namespace Ruvelo\Inbox;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Notifications\Channels\DatabaseChannel as LaravelDatabaseChannel;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Ruvelo\Inbox\Console\SendDigests;
use Ruvelo\Inbox\Events\AllNotificationsRead;
use Ruvelo\Inbox\Events\NotificationDeleted;
use Ruvelo\Inbox\Events\NotificationRead;
use Ruvelo\Inbox\Events\NotificationUnread;
use Ruvelo\Inbox\Listeners\BroadcastInboxChanges;
use Ruvelo\Inbox\Models\Digest;
use Ruvelo\Inbox\Models\Notification;
use Ruvelo\Inbox\Notifications\DatabaseChannel;

class InboxServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/inbox.php', 'inbox');

        // Lets InboxNotification classes skip toDatabase()/toArray(). An app
        // that already swapped the database channel keeps its own.
        if (! $this->app->bound(LaravelDatabaseChannel::class)) {
            $this->app->bind(LaravelDatabaseChannel::class, DatabaseChannel::class);
        }
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'inbox');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'inbox');
        Blade::componentNamespace('Ruvelo\\Inbox\\View\\Components', 'inbox');

        // The pages extend inbox::layout, which reads inbox.layout itself. These
        // two are for views published before it did, so they keep working.
        View::composer(['inbox::index', 'inbox::preferences'], function ($view): void {
            $layout = config('inbox.layout');
            $view->with('inboxLayout', is_string($layout) && $layout !== '' ? $layout : 'inbox::layout');
            $view->with('inboxSection', (string) config('inbox.section', 'content'));
        });

        // Live updates: each listener checks Inbox::live() when it runs, so
        // config changed at runtime (and in tests) is respected.
        Event::listen(NotificationSent::class, [BroadcastInboxChanges::class, 'sent']);
        Event::listen([NotificationRead::class, NotificationUnread::class, NotificationDeleted::class, AllNotificationsRead::class], [BroadcastInboxChanges::class, 'changed']);

        if (config('inbox.routes', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if (config('inbox.api.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

        if (config('inbox.run_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([SendDigests::class]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
                $time = config('inbox.digests.schedule');

                if (Inbox::digestsEnabled() && is_string($time) && $time !== '') {
                    $schedule->command('inbox:send-digests')
                        ->dailyAt($time)
                        ->timezone(Inbox::timezone())
                        ->withoutOverlapping();
                }

                // Off unless inbox.prune sets an age: model:prune only
                // looks at the app's own models otherwise.
                $models = array_keys(array_filter([
                    Notification::class => Notification::pruneAfterDays(),
                    Digest::class => Digest::pruneAfterDays(),
                ]));

                if ($models !== []) {
                    $schedule->command('model:prune', ['--model' => $models])
                        ->daily()
                        ->name('inbox:prune')
                        ->withoutOverlapping()
                        ->onOneServer();
                }
            });

            $this->publishes([
                __DIR__.'/../config/inbox.php' => config_path('inbox.php'),
            ], 'inbox-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/inbox'),
            ], 'inbox-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/inbox'),
            ], 'inbox-lang');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'inbox-migrations');
        }
    }
}
