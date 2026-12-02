<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Ruvelo\Inbox\Digests\DigestSummary;
use Ruvelo\Inbox\Events\DigestSent;
use Ruvelo\Inbox\Exceptions\UnknownPreference;
use Ruvelo\Inbox\Inbox;
use Ruvelo\Inbox\InboxMessage;
use Ruvelo\Inbox\Models\Digest;
use Ruvelo\Inbox\Models\DigestSubscription;
use Ruvelo\Inbox\Models\Notification;
use Ruvelo\Inbox\Notifications\InboxDigest;
use Ruvelo\Inbox\Tests\Fixtures\InvoicePaid;
use Ruvelo\Inbox\Tests\Fixtures\TeammateJoined;
use Ruvelo\Inbox\Tests\Fixtures\User;
use Ruvelo\Inbox\Tests\TestCase;

class DigestsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('inbox.digests.enabled', true);
        $app['config']->set('inbox.preferences', [
            InvoicePaid::class => ['label' => 'Invoice paid', 'channels' => ['mail', 'database']],
            TeammateJoined::class => ['label' => 'Teammates', 'channels' => ['mail', 'database', 'digest'], 'defaults' => ['digest' => true]],
            'security' => ['label' => 'Security alerts', 'channels' => ['mail', 'database'], 'required' => true],
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-03 08:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function notification(User $user, string $type, string $title, string $ago = '2 hours'): Notification
    {
        return Notification::factory()->to($user)->ofType($type)
            ->message(InboxMessage::make($title, 'Body of '.$title, '/go/'.md5($title)))
            ->sentAt(Carbon::now()->sub($ago))
            ->create();
    }

    public function test_frequency_is_opt_in_and_validated(): void
    {
        $maya = $this->user();

        $this->assertSame('none', Inbox::digestFrequency($maya));
        $this->assertTrue(Inbox::setDigestFrequency($maya, 'weekly'));
        $this->assertFalse(Inbox::setDigestFrequency($maya, 'weekly'), 'no change');
        $this->assertSame('weekly', Inbox::digestFrequency($maya));
        $this->assertTrue(Inbox::setDigestFrequency($maya, 'none'));
        $this->assertSame(0, DigestSubscription::query()->count());

        $this->expectException(UnknownPreference::class);
        Inbox::setDigestFrequency($maya, 'hourly');
    }

    public function test_the_digest_groups_unread_notifications_since_a_time(): void
    {
        $maya = $this->user();
        $this->notification($maya, InvoicePaid::class, 'Invoice 1 paid', '5 hours');
        $this->notification($maya, TeammateJoined::class, 'Ana joined', '3 hours');
        $this->notification($maya, InvoicePaid::class, 'Invoice 2 paid', '1 hour');
        $this->notification($maya, InvoicePaid::class, 'Old invoice', '3 days');
        Notification::factory()->to($maya)->read()->ofType(InvoicePaid::class)->message(['title' => 'Read one'])->create();
        $this->notification($this->user('Tom'), InvoicePaid::class, 'Tom’s invoice');

        $summary = Inbox::digest($maya, 'daily', Carbon::now()->subDay());

        $this->assertSame(3, $summary->total);
        $this->assertSame([InvoicePaid::class, TeammateJoined::class], array_column($summary->groups, 'type'));
        $this->assertSame(['Invoice paid', 'Teammates'], array_column($summary->groups, 'label'));
        $this->assertSame([2, 1], array_column($summary->groups, 'count'));
        $this->assertSame(['Invoice 2 paid', 'Invoice 1 paid'], array_map(fn ($n) => $n->message()->title, $summary->groups[0]['notifications']));
        $this->assertSame(0, $summary->more());
    }

    public function test_the_digest_is_capped(): void
    {
        config(['inbox.digests.max_items' => 3]);
        $maya = $this->user();
        foreach (range(1, 5) as $i) {
            $this->notification($maya, InvoicePaid::class, "Invoice {$i} paid", "{$i} minutes");
        }

        $summary = Inbox::digest($maya, 'daily', Carbon::now()->subDay());

        $this->assertSame(5, $summary->total);
        $this->assertSame(5, $summary->groups[0]['count']);
        $this->assertCount(3, $summary->notifications());
        $this->assertSame(2, $summary->more());
    }

    public function test_the_digest_respects_preferences(): void
    {
        $maya = $this->user();
        $this->notification($maya, InvoicePaid::class, 'Invoice paid');
        $this->notification($maya, TeammateJoined::class, 'Ana joined');
        $this->notification($maya, 'security', 'New sign-in');
        $this->notification($maya, 'App\\Notifications\\Unregistered', 'Something else');

        // In app off for invoices (no digest channel); digest off for teammates.
        Inbox::updatePreferences($maya, [
            InvoicePaid::class => ['database' => false, 'mail' => true],
            TeammateJoined::class => ['digest' => false],
        ]);

        $types = array_column(Inbox::digest($maya, 'daily', Carbon::now()->subDay())->groups, 'type');

        $this->assertSame(['App\\Notifications\\Unregistered', 'security'], collect($types)->sort()->values()->all());
    }

    public function test_the_command_sends_one_grouped_email_and_records_it(): void
    {
        NotificationFacade::fake();
        Event::fake([DigestSent::class]);
        $maya = $this->user();
        Inbox::setDigestFrequency($maya, 'daily');
        $listed = $this->notification($maya, InvoicePaid::class, 'Invoice 1 paid');
        $this->notification($maya, TeammateJoined::class, 'Ana joined', '30 hours');

        $this->artisan('inbox:send-digests')
            ->expectsOutputToContain('Sent 1 digest, skipped 0')
            ->assertSuccessful();

        NotificationFacade::assertSentToTimes($maya, InboxDigest::class, 1);
        NotificationFacade::assertSentTo($maya, InboxDigest::class, function (InboxDigest $digest, array $channels) use ($maya): bool {
            return $channels === ['mail']
                && $digest->summary->total === 1
                && $digest->summary->subject() === 'You have 1 unread notification'
                && $digest->via($maya) === ['mail'];
        });

        $record = Digest::query()->sole();
        $this->assertSame(1, $record->notifications_count);
        $this->assertSame([$listed->id], $record->notification_ids);
        $this->assertSame('daily', $record->frequency);
        $this->assertTrue(Carbon::now()->equalTo($record->sent_at));
        $this->assertTrue(Carbon::now()->equalTo(DigestSubscription::query()->sole()->last_sent_at));
        Event::assertDispatched(DigestSent::class, fn (DigestSent $event) => $event->digest->is($record));
    }

    public function test_empty_digests_are_never_sent(): void
    {
        NotificationFacade::fake();
        $maya = $this->user();
        Inbox::setDigestFrequency($maya, 'daily');
        Notification::factory()->to($maya)->read()->create();
        $this->notification($maya, InvoicePaid::class, 'Too old', '2 days');

        $this->artisan('inbox:send-digests')
            ->expectsOutputToContain('Sent 0 digests, skipped 1 with nothing unread')
            ->assertSuccessful();

        NotificationFacade::assertNothingSent();
        $this->assertSame(0, Digest::query()->count());
        $this->assertNull(DigestSubscription::query()->sole()->last_sent_at);
    }

    public function test_only_due_digests_are_sent_and_only_since_the_last_one(): void
    {
        NotificationFacade::fake();
        $daily = $this->user('Daily');
        $weekly = $this->user('Weekly');
        $recent = $this->user('Recent');
        Inbox::setDigestFrequency($daily, 'daily');
        Inbox::setDigestFrequency($weekly, 'weekly');
        Inbox::setDigestFrequency($recent, 'daily');
        DigestSubscription::query()->ownedBy($daily)->update(['last_sent_at' => Carbon::now()->subDay()->addSeconds(5)]);
        DigestSubscription::query()->ownedBy($weekly)->update(['last_sent_at' => Carbon::now()->subDays(3)]);
        DigestSubscription::query()->ownedBy($recent)->update(['last_sent_at' => Carbon::now()->subHours(2)]);

        $this->notification($daily, InvoicePaid::class, 'Before the last digest', '25 hours');
        $this->notification($daily, InvoicePaid::class, 'After it', '3 hours');
        $this->notification($weekly, InvoicePaid::class, 'Not due yet');
        $this->notification($recent, InvoicePaid::class, 'Not due either', '1 hour');

        $this->artisan('inbox:send-digests')->assertSuccessful();

        NotificationFacade::assertSentToTimes($daily, InboxDigest::class, 1);
        NotificationFacade::assertSentTo($daily, InboxDigest::class, fn (InboxDigest $digest): bool => $digest->summary->total === 1
            && $digest->summary->notifications()[0]->message()->title === 'After it');
        NotificationFacade::assertNotSentTo($weekly, InboxDigest::class);
        NotificationFacade::assertNotSentTo($recent, InboxDigest::class);

        // A week later, the weekly one is due.
        Carbon::setTestNow(Carbon::now()->addDays(4));
        $this->artisan('inbox:send-digests', ['--frequency' => ['weekly']])->assertSuccessful();
        NotificationFacade::assertSentToTimes($weekly, InboxDigest::class, 1);
        NotificationFacade::assertSentToTimes($daily, InboxDigest::class, 1);
    }

    public function test_dry_run_sends_and_records_nothing(): void
    {
        NotificationFacade::fake();
        $maya = $this->user();
        Inbox::setDigestFrequency($maya, 'daily');
        $this->notification($maya, InvoicePaid::class, 'Invoice paid');

        $this->artisan('inbox:send-digests', ['--dry-run' => true])
            ->expectsOutputToContain('Would send 1 digest')
            ->assertSuccessful();

        NotificationFacade::assertNothingSent();
        $this->assertSame(0, Digest::query()->count());
    }

    public function test_the_command_does_nothing_while_digests_are_off(): void
    {
        NotificationFacade::fake();
        $maya = $this->user();
        Inbox::setDigestFrequency($maya, 'daily');
        $this->notification($maya, InvoicePaid::class, 'Invoice paid');
        config(['inbox.digests.enabled' => false]);

        $this->artisan('inbox:send-digests')->expectsOutputToContain('Digests are off')->assertSuccessful();
        $this->artisan('inbox:send-digests', ['--frequency' => ['hourly']])->assertSuccessful();

        NotificationFacade::assertNothingSent();
    }

    public function test_an_unknown_frequency_is_rejected(): void
    {
        $this->artisan('inbox:send-digests', ['--frequency' => ['hourly']])->assertFailed();
    }

    public function test_the_email_is_phone_friendly_markdown_and_escaped(): void
    {
        $maya = $this->user();
        $this->notification($maya, InvoicePaid::class, 'Invoice [1](javascript:alert(1)) <b>paid</b>');
        $this->notification($maya, TeammateJoined::class, 'Ana joined');

        $mail = (new InboxDigest(Inbox::digest($maya, 'weekly', Carbon::now()->subWeek())))->toMail($maya);
        $html = (string) $mail->render();

        $this->assertSame('You have 2 unread notifications', $mail->subject);
        $this->assertStringContainsString('name="viewport"', $html);
        $this->assertStringContainsString('Invoice paid (1)', $html);
        $this->assertStringContainsString('Teammates (1)', $html);
        $this->assertStringContainsString('over the last week', $html);
        $this->assertStringContainsString(route('inbox.index', ['filter' => 'unread']), str_replace('&amp;', '&', $html));
        $this->assertStringContainsString(route('inbox.open', Notification::query()->where('type', TeammateJoined::class)->value('id')), $html);
        $this->assertStringContainsString(route('inbox.preferences'), $html);
        $this->assertStringNotContainsString('<b>paid</b>', $html);
        $this->assertStringContainsString('&lt;b&gt;paid&lt;/b&gt;', $html, 'escaped once, not twice');
        $this->assertStringNotContainsString('&amp;lt;', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
    }

    public function test_markdown_escaping(): void
    {
        $this->assertSame('\[a\]\(b\) \*c\* \#d', DigestSummary::markdown("[a](b)\n *c*  #d"));
    }

    public function test_the_preferences_page_offers_and_saves_the_digest(): void
    {
        $maya = $this->user();

        $this->actingAs($maya)->get('/inbox/preferences')
            ->assertOk()
            ->assertSee('Email digest')
            ->assertSee('name="digest" value="none" checked', false)
            ->assertSee('value="weekly"', false);

        $this->actingAs($maya)->put('/inbox/preferences', ['digest' => 'weekly'])
            ->assertRedirect(route('inbox.preferences'))
            ->assertSessionHas('inbox.status', 'Preferences saved.');
        $this->assertSame('weekly', Inbox::digestFrequency($maya));

        $this->actingAs($maya)->put('/inbox/preferences', ['digest' => 'hourly'])->assertSessionHasErrors('digest');
    }

    public function test_the_preferences_page_hides_the_digest_when_off(): void
    {
        config(['inbox.digests.enabled' => false]);

        $this->actingAs($this->user())->get('/inbox/preferences')->assertOk()->assertDontSee('Email digest');
    }

    public function test_the_json_api_reads_and_writes_the_digest(): void
    {
        $maya = $this->user();

        $this->actingAs($maya)->getJson('/api/inbox/preferences')
            ->assertOk()
            ->assertJsonPath('digest.frequency', 'none')
            ->assertJsonPath('digest.frequencies', ['none', 'daily', 'weekly']);

        $this->actingAs($maya)->putJson('/api/inbox/preferences', ['digest' => 'daily'])
            ->assertOk()
            ->assertJsonPath('digest.frequency', 'daily');

        $this->actingAs($maya)->putJson('/api/inbox/preferences', ['digest' => 'hourly'])->assertUnprocessable();

        config(['inbox.digests.enabled' => false]);
        $this->actingAs($maya)->getJson('/api/inbox/preferences')->assertOk()->assertJsonMissingPath('digest');
    }

    public function test_the_command_is_scheduled_when_enabled(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'inbox:send-digests'));

        $this->assertCount(1, $events);
        $this->assertSame('0 8 * * *', $events->first()->expression);
    }
}
