<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Tests\Feature;

use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Vite;
use Ruvelo\Inbox\Inbox;
use Ruvelo\Inbox\InboxMessage;
use Ruvelo\Inbox\Models\Digest;
use Ruvelo\Inbox\Models\Notification;
use Ruvelo\Inbox\Notifications\InboxDigest;
use Ruvelo\Inbox\Tests\Fixtures\BillingReminder;
use Ruvelo\Inbox\Tests\Fixtures\InvoicePaid;
use Ruvelo\Inbox\Tests\Fixtures\RefundIssued;
use Ruvelo\Inbox\Tests\TestCase;

/**
 * Preference keys that aren't the stored type, failures that mustn't
 * spread, and the small things a real app runs into.
 */
class HardeningTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('queue.default', 'sync');
        $app['config']->set('inbox.digests.enabled', true);
        $app['config']->set('inbox.preferences', [
            InvoicePaid::class => ['label' => 'Invoice paid', 'channels' => ['mail', 'database']],
            'billing' => ['label' => 'Billing', 'channels' => ['database']],
            RefundIssued::class => ['label' => 'Refunds', 'channels' => ['mail', 'database']],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_aliases_and_database_types_share_the_preference_their_via_used(): void
    {
        $maya = $this->user();
        $maya->notify(new BillingReminder);
        $maya->notify(new RefundIssued);

        $refund = Notification::query()->where('type', 'refund.issued')->sole();
        $this->assertSame(RefundIssued::class, $refund->data[Inbox::KEY]);
        $this->assertSame('billing', Notification::query()->where('type', BillingReminder::class)->sole()->data[Inbox::KEY]);

        // Labels come from the registered type, not the class or the stored name.
        $this->assertSame([BillingReminder::class => 'Billing', 'refund.issued' => 'Refunds'], Inbox::types($maya));
        $this->assertSame('Refunds', Inbox::typeLabel('refund.issued', $refund->data));

        $this->assertSame(2, Inbox::digest($maya, 'daily', Carbon::now()->subDay())->total);

        Inbox::updatePreferences($maya, ['billing' => ['database' => false], RefundIssued::class => ['database' => false]]);
        $this->assertSame(0, Inbox::digest($maya, 'daily', Carbon::now()->subDay())->total);
    }

    public function test_rows_stored_before_the_key_was_recorded_fall_back_to_the_class(): void
    {
        $maya = $this->user();
        Notification::factory()->to($maya)->ofType(BillingReminder::class)
            ->message(InboxMessage::make('Old reminder'))->create();

        $this->assertSame('billing', Inbox::preferenceKey(BillingReminder::class));
        $this->assertSame(['Billing'], array_values(Inbox::types($maya)));
    }

    public function test_one_failing_digest_doesnt_stop_the_others(): void
    {
        $ann = $this->user('Ann');
        $bob = $this->user('Bob');
        foreach ([$ann, $bob] as $user) {
            Inbox::setDigestFrequency($user, 'daily');
            Notification::factory()->to($user)->ofType(InvoicePaid::class)
                ->message(InboxMessage::make('Invoice paid'))->sentAt(Carbon::now()->subHour())->create();
        }
        Event::listen(NotificationSending::class, function (NotificationSending $event) use ($ann): void {
            if ($event->notification instanceof InboxDigest && $event->notifiable->is($ann)) {
                throw new \RuntimeException('550 mailbox unavailable');
            }
        });

        $this->artisan('inbox:send-digests')
            ->expectsOutputToContain('Sent 1 digest')
            ->expectsOutputToContain('1 digest failed and will be retried')
            ->assertFailed();

        $this->assertSame([(string) $bob->getKey()], Digest::query()->pluck('notifiable_id')->all());
    }

    public function test_a_queued_notification_checks_the_choice_again_when_sent(): void
    {
        $maya = $this->user();
        $refund = new RefundIssued;
        $this->assertSame(['mail', 'database'], $refund->via($maya));

        // Switched off while the job waited in the queue.
        Inbox::updatePreferences($maya, [RefundIssued::class => ['mail' => false]]);

        $this->assertFalse($refund->shouldSend($maya, 'mail'));
        $this->assertTrue($refund->shouldSend($maya, 'database'));
        $this->assertTrue((new InvoicePaid)->shouldSend($maya, 'mail'), 'sent straight away: via() already checked');
    }

    public function test_a_presenter_that_throws_falls_back_instead_of_breaking_the_bell(): void
    {
        $maya = $this->user();
        Notification::factory()->to($maya)->ofType(InvoicePaid::class)
            ->message(InboxMessage::make('Invoice #7 paid'))->create();
        Inbox::present(InvoicePaid::class, fn (array $data) => InboxMessage::make('Invoice '.$data['number']));

        $this->assertSame('Invoice #7 paid', Inbox::latest($maya)->sole()->message()->title);

        $this->actingAs($maya)->get(route('inbox.bell'))->assertOk()->assertSee('Invoice #7 paid');
    }

    public function test_a_prefetch_of_open_doesnt_mark_it_read(): void
    {
        $maya = $this->user();
        $maya->notify(new InvoicePaid);
        $id = Notification::query()->sole()->id;
        $this->actingAs($maya);

        $this->get(route('inbox.open', $id), ['Sec-Purpose' => 'prefetch'])->assertRedirect('/invoices/1042');
        $this->assertSame(1, Inbox::unreadCount($maya));

        $this->get(route('inbox.open', $id))->assertRedirect('/invoices/1042');
        $this->assertSame(0, Inbox::unreadCount($maya));
    }

    public function test_read_all_reports_the_real_unread_count(): void
    {
        $maya = $this->user();
        $maya->notify(new InvoicePaid);

        $this->actingAs($maya)->postJson(route('inbox.api.read-all'))->assertOk()->assertJson(['marked' => 1, 'unread' => 0]);
    }

    public function test_urls_with_control_characters_are_dropped(): void
    {
        $this->assertNull(InboxMessage::fromArray(['title' => 'x', 'url' => "/\t/evil.example"])?->url);
        $this->assertNull(InboxMessage::fromArray(['title' => 'x', 'url' => "https://ok.exa\nmple/"])?->url);
        $this->assertSame('/fine', InboxMessage::fromArray(['title' => 'x', 'url' => '/fine'])?->url);
    }

    public function test_a_nonce_is_added_when_the_app_uses_one(): void
    {
        Vite::useCspNonce('abc123');
        $this->actingAs($this->user());

        $html = Blade::render('<x-inbox::bell />');

        $this->assertMatchesRegularExpression('/<style\s+nonce="abc123"\s*>/', $html);
        $this->assertMatchesRegularExpression('/<script\s+nonce="abc123"\s*>/', $html);
    }
}
