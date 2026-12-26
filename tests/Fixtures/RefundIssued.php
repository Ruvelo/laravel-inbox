<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Tests\Fixtures;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Ruvelo\Inbox\Notifications\RespectsInboxPreferences;

/**
 * Queued, and stored under a databaseType() rather than its class.
 */
class RefundIssued extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsInboxPreferences;

    public function databaseType(object $notifiable): string
    {
        return 'refund.issued';
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, ['mail', 'database']);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => 'Refund issued'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->line('Refunded');
    }
}
