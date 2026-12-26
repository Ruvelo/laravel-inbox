<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Tests\Fixtures;

use Illuminate\Notifications\Notification;
use Ruvelo\Inbox\Notifications\RespectsInboxPreferences;

/**
 * Shares the "billing" switch with other notifications through inboxType().
 */
class BillingReminder extends Notification
{
    use RespectsInboxPreferences;

    public function inboxType(): string
    {
        return 'billing';
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, ['database']);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => 'Your invoice is due'];
    }
}
