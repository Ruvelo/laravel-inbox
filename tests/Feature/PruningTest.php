<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Ruvelo\Inbox\InboxMessage;
use Ruvelo\Inbox\Models\Digest;
use Ruvelo\Inbox\Models\Notification;
use Ruvelo\Inbox\Tests\Fixtures\InvoicePaid;
use Ruvelo\Inbox\Tests\Fixtures\User;
use Ruvelo\Inbox\Tests\TestCase;

class PruningTest extends TestCase
{
    private function notification(User $user, string $sent, ?string $read): Notification
    {
        $factory = Notification::factory()->to($user)->ofType(InvoicePaid::class)
            ->message(InboxMessage::make('Invoice paid'))
            ->sentAt(Carbon::parse($sent));

        return ($read === null ? $factory->unread() : $factory->read(Carbon::parse($read)))->create();
    }

    private function digest(User $user, string $sent): Digest
    {
        return Digest::query()->create([
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => (string) $user->getKey(),
            'frequency' => 'daily',
            'notifications_count' => 1,
            'notification_ids' => [],
            'sent_at' => Carbon::parse($sent),
        ]);
    }

    /** @return list<string> */
    private function pruneCommands(): array
    {
        $this->app->forgetInstance(Schedule::class);

        return collect($this->app->make(Schedule::class)->events())
            ->map(fn (Event $event): string => (string) $event->command)
            ->filter(fn (string $command): bool => str_contains($command, 'model:prune'))
            ->values()
            ->all();
    }

    public function test_by_default_nothing_is_pruned_or_scheduled(): void
    {
        Carbon::setTestNow('2026-12-26 10:00:00');
        $maya = $this->user();
        $this->notification($maya, '2025-01-01', '2025-01-02');
        $this->digest($maya, '2025-01-01');

        $this->artisan('model:prune', ['--model' => [Notification::class, Digest::class]])->assertSuccessful();

        $this->assertSame(1, Notification::query()->count());
        $this->assertSame(1, Digest::query()->count());
        $this->assertSame([], $this->pruneCommands());
    }

    public function test_read_notifications_and_digests_older_than_the_setting_go(): void
    {
        Carbon::setTestNow('2026-12-26 10:00:00');
        config(['inbox.prune.read_after_days' => 30, 'inbox.prune.digests_after_days' => 90]);
        $maya = $this->user();
        $old = $this->notification($maya, '2026-10-01', '2026-10-02');
        $recent = $this->notification($maya, '2026-10-01', '2026-12-20');
        $unread = $this->notification($maya, '2025-01-01', null);
        $this->digest($maya, '2026-08-01');
        $kept = $this->digest($maya, '2026-11-01');

        $this->artisan('model:prune', ['--model' => [Notification::class, Digest::class]])->assertSuccessful();

        $this->assertEqualsCanonicalizing([$recent->id, $unread->id], Notification::query()->pluck('id')->all());
        $this->assertNull(Notification::query()->find($old->id));
        $this->assertSame([$kept->id], Digest::query()->pluck('id')->all());

        $commands = $this->pruneCommands();
        $this->assertCount(1, $commands);
        $this->assertStringContainsString('Notification', $commands[0]);
        $this->assertStringContainsString('Digest', $commands[0]);
    }
}
