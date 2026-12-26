<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Ruvelo\Inbox\Inbox;

/**
 * For notifications people can switch off on the preferences page.
 *
 *     use RespectsInboxPreferences;
 *
 *     public function via(object $notifiable): array
 *     {
 *         return $this->preferredChannels($notifiable, ['mail', 'database']);
 *     }
 *
 * The type is the notification's class; override inboxType() to share
 * one preference between several notifications.
 */
trait RespectsInboxPreferences
{
    /**
     * The key this notification's preferences are stored under.
     */
    public function inboxType(): string
    {
        return static::class;
    }

    /**
     * The channels from `$channels` this notifiable hasn't turned off.
     * Anonymous notifiables (Notification::route(...)) get them all.
     *
     * @param  list<string>  $channels
     * @return list<string>
     */
    protected function preferredChannels(object $notifiable, array $channels): array
    {
        if (! $notifiable instanceof Model) {
            return array_values($channels);
        }

        return Inbox::filterChannels($notifiable, $this->inboxType(), $channels);
    }

    /**
     * A queued notification's via() ran when it was queued; check again
     * when it's sent, in case the person switched the channel off in
     * between. Sent straight away, via() just checked, so nothing to do.
     * Define your own shouldSend() to replace this.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $this instanceof ShouldQueue || ! $notifiable instanceof Model) {
            return true;
        }

        return Inbox::wants($notifiable, $this->inboxType(), $channel);
    }
}
