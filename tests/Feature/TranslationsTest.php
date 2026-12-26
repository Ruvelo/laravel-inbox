<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Ruvelo\Inbox\Inbox;
use Ruvelo\Inbox\InboxMessage;
use Ruvelo\Inbox\Models\Notification;
use Ruvelo\Inbox\Notifications\InboxDigest;
use Ruvelo\Inbox\Tests\Fixtures\InvoicePaid;
use Ruvelo\Inbox\Tests\TestCase;

class TranslationsTest extends TestCase
{
    private function french(): void
    {
        app('translator')->addLines([
            'inbox.notifications' => 'Notifications FR',
            'inbox.mark_all_read' => 'Tout marquer comme lu',
            'inbox.today' => 'Aujourd’hui',
            'inbox.marked_read' => 'Marquée comme lue.',
            'inbox.digest.subject' => 'Vous avez :count notification non lue|Vous avez :count notifications non lues',
            'inbox.digest.open' => 'Ouvrir la boîte',
        ], 'fr', 'inbox');
        app('translator')->addLines(['*.Email' => 'Courriel'], 'fr');
        app()->setLocale('fr');
    }

    public function test_the_pages_the_bell_and_the_flash_follow_the_locale(): void
    {
        Carbon::setTestNow('2026-12-03 08:00:00');
        $maya = $this->user();
        $notification = Notification::factory()->to($maya)->ofType(InvoicePaid::class)->message(InboxMessage::make('Invoice paid'))->sentAt(Carbon::now()->subHour())->create();
        $this->french();
        $this->actingAs($maya);

        $this->get('/inbox')->assertOk()->assertSee('<h1>Notifications FR</h1>', false)->assertSee('Tout marquer comme lu')->assertSee('Aujourd’hui');
        $this->assertStringContainsString('Tout marquer comme lu', Blade::render('<x-inbox::bell />'));
        $this->followingRedirects()->post("/inbox/{$notification->id}/read")->assertSee('Marquée comme lue.');
        $this->assertSame('Courriel', Inbox::channelLabel('mail'));
    }

    public function test_the_digest_follows_the_locale(): void
    {
        Carbon::setTestNow('2026-12-03 08:00:00');
        config(['inbox.digests.enabled' => true]);
        $maya = $this->user();
        Notification::factory()->to($maya)->ofType(InvoicePaid::class)->message(InboxMessage::make('Invoice paid'))->sentAt(Carbon::now()->subHour())->unread()->create();
        $this->french();

        $mail = (new InboxDigest(Inbox::digest($maya, 'daily', Carbon::now()->subDay())))->toMail($maya);

        $this->assertSame('Vous avez 1 notification non lue', $mail->subject);
        $this->assertStringContainsString('Ouvrir la boîte', (string) $mail->render());
    }

    public function test_english_is_unchanged(): void
    {
        $this->assertSame('You have 2 unread notifications', (string) trans_choice('inbox::inbox.digest.subject', 2));
        $this->assertSame('Nothing to mark: you’re all caught up.', (string) trans_choice('inbox::inbox.marked_all', 0));
        $this->assertSame('Marked 1 notification as read.', (string) trans_choice('inbox::inbox.marked_all', 1));
        $this->assertSame('Marked 7 notifications as read.', (string) trans_choice('inbox::inbox.marked_all', 7));
    }
}
