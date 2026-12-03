<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Tests\Feature;

use Illuminate\Broadcasting\BroadcastEvent;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Ruvelo\Inbox\Events\InboxChanged;
use Ruvelo\Inbox\Inbox;
use Ruvelo\Inbox\Models\Notification;
use Ruvelo\Inbox\Tests\Fixtures\ExportReadyNotification;
use Ruvelo\Inbox\Tests\Fixtures\InvoicePaid;
use Ruvelo\Inbox\Tests\Fixtures\TeammateJoined;
use Ruvelo\Inbox\Tests\TestCase;

class LiveUpdatesTest extends TestCase
{
    public function test_live_updates_are_off_by_default(): void
    {
        $this->assertFalse(config('inbox.live.enabled'));

        foreach ([null, 'null', 'log', 'reverb', 'pusher', 'ably'] as $driver) {
            config(['broadcasting.default' => $driver]);
            $this->assertFalse(Inbox::live(), "off by default, even with the [{$driver}] broadcaster");
        }
    }

    public function test_auto_follows_the_broadcaster(): void
    {
        config(['inbox.live.enabled' => 'auto']);

        foreach ([null, 'null', 'log'] as $driver) {
            config(['broadcasting.default' => $driver]);
            $this->assertFalse(Inbox::live(), "off with the [{$driver}] broadcaster");
        }

        foreach (['reverb', 'pusher', 'ably'] as $driver) {
            config(['broadcasting.default' => $driver]);
            $this->assertTrue(Inbox::live(), "on with [{$driver}]");
        }

        config(['inbox.live.enabled' => false]);
        $this->assertFalse(Inbox::live(), 'false wins over a configured broadcaster');

        config(['broadcasting.default' => 'log', 'inbox.live.enabled' => true]);
        $this->assertTrue(Inbox::live(), 'true wins over the log broadcaster');

        config(['inbox.live.enabled' => 'false']);
        $this->assertFalse(Inbox::live(), 'env strings work');

        config(['broadcasting.default' => 'reverb', 'inbox.live.enabled' => 'auto']);
        $this->assertTrue(Inbox::live(), 'INBOX_LIVE=auto works');

        config(['broadcasting.default' => 'log', 'inbox.live.enabled' => 'true']);
        $this->assertTrue(Inbox::live(), 'INBOX_LIVE=true works');
    }

    public function test_a_stored_notification_is_broadcast_on_the_private_channel(): void
    {
        config(['inbox.live.enabled' => true]);
        Event::fake([InboxChanged::class]);
        $maya = $this->user();

        $maya->notify(new InvoicePaid('2288'));

        Event::assertDispatchedTimes(InboxChanged::class, 1);
        Event::assertDispatched(InboxChanged::class, function (InboxChanged $event) use ($maya): bool {
            $channel = $event->broadcastOn();
            $payload = $event->broadcastWith();

            return $channel instanceof PrivateChannel
                && $channel->name === 'private-Ruvelo.Inbox.Tests.Fixtures.User.'.$maya->id
                && $event->broadcastAs() === 'inbox.changed'
                && $payload['reason'] === 'created'
                && $payload['unread'] === 1
                && $payload['notification']['title'] === 'Invoice #2288 paid'
                && $payload['notification']['url'] === '/invoices/2288'
                && $payload['notification']['id'] === Notification::query()->value('id')
                && ! array_key_exists('payload', $payload['notification']);
        });
    }

    public function test_the_inbox_message_contract_is_broadcast_too(): void
    {
        config(['inbox.live.enabled' => true]);
        Event::fake([InboxChanged::class]);
        $maya = $this->user();

        $maya->notify(new TeammateJoined);
        $maya->notify(new ExportReadyNotification);

        Event::assertDispatchedTimes(InboxChanged::class, 2);
        Event::assertDispatched(InboxChanged::class, fn (InboxChanged $event): bool => $event->notification !== null
            && $event->notification['type'] === ExportReadyNotification::class
            && $event->notification['title'] === 'Export ready'
            && $event->unread === 2);
    }

    public function test_nothing_is_broadcast_by_default(): void
    {
        config(['broadcasting.default' => 'reverb']);
        Event::fake([InboxChanged::class]);
        $maya = $this->user();

        $maya->notify(new InvoicePaid);
        Inbox::markAllRead($maya);

        Event::assertNotDispatched(InboxChanged::class);
    }

    public function test_nothing_is_broadcast_when_live_updates_are_off(): void
    {
        config(['broadcasting.default' => 'null', 'inbox.live.enabled' => 'auto']);
        Event::fake([InboxChanged::class]);
        $maya = $this->user();

        $maya->notify(new InvoicePaid);
        Inbox::markAllRead($maya);

        Event::assertNotDispatched(InboxChanged::class);
    }

    public function test_only_the_database_channel_is_broadcast(): void
    {
        config(['inbox.live.enabled' => true]);
        Event::fake([InboxChanged::class]);
        $maya = $this->user();
        Inbox::preferences([InvoicePaid::class => ['channels' => ['mail', 'database'], 'defaults' => ['database' => false]]]);

        $maya->notify(new InvoicePaid);

        Event::assertNotDispatched(InboxChanged::class);
    }

    public function test_reads_and_deletes_broadcast_the_new_count(): void
    {
        config(['inbox.live.enabled' => true]);
        $maya = $this->user();
        $notifications = Notification::factory()->to($maya)->count(3)->create();
        Event::fake([InboxChanged::class]);

        Inbox::markRead($notifications[0]);
        Inbox::markUnread($notifications[0]);
        Inbox::delete($notifications[1]);
        Inbox::markAllRead($maya);

        $reasons = [];
        Event::assertDispatched(InboxChanged::class, function (InboxChanged $event) use (&$reasons): bool {
            $reasons[] = [$event->reason, $event->unread, $event->notification];

            return true;
        });

        $this->assertSame([
            ['read', 2, null],
            ['unread', 3, null],
            ['deleted', 2, null],
            ['read-all', 0, null],
        ], $reasons);
    }

    public function test_it_is_queued_through_laravel_broadcasting(): void
    {
        config(['inbox.live.enabled' => true, 'inbox.live.queue' => 'broadcasts']);
        Queue::fake();
        $maya = $this->user();

        $maya->notify(new TeammateJoined);

        Queue::assertPushedOn('broadcasts', BroadcastEvent::class, fn (BroadcastEvent $job): bool => $job->event instanceof InboxChanged
            && $job->event->reason === 'created');
    }

    public function test_the_bell_listens_for_inbox_changes(): void
    {
        $maya = $this->user();

        $html = $this->actingAs($maya)->blade('<x-inbox::bell />')->__toString();

        $this->assertStringContainsString('data-channel="Ruvelo.Inbox.Tests.Fixtures.User.'.$maya->id.'"', $html);
        $this->assertStringContainsString(".listen('.inbox.changed'", $html);
        $this->assertStringContainsString('data-poll="30"', $html, 'polling stays on as the fallback');
    }

    public function test_the_inbox_page_shows_new_arrivals_only_when_live(): void
    {
        $maya = $this->user();

        config(['broadcasting.default' => 'reverb']);
        $this->actingAs($maya)->get('/inbox')->assertOk()->assertDontSee('data-inbox-live-channel="', false);

        config(['inbox.live.enabled' => 'auto', 'broadcasting.default' => 'null']);
        $this->actingAs($maya)->get('/inbox')->assertOk()->assertDontSee('data-inbox-live-channel="', false)->assertDontSee('data-inbox-live-banner ', false);

        config(['broadcasting.default' => 'reverb']);
        $this->actingAs($maya)->get('/inbox')
            ->assertOk()
            ->assertSee('data-inbox-live-channel="Ruvelo.Inbox.Tests.Fixtures.User.'.$maya->id.'"', false)
            ->assertSee('data-inbox-live-banner hidden', false);
    }
}
