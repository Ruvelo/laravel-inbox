<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Listeners;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Events\NotificationSent;
use Ruvelo\Inbox\Events\AllNotificationsRead;
use Ruvelo\Inbox\Events\InboxChanged;
use Ruvelo\Inbox\Events\NotificationDeleted;
use Ruvelo\Inbox\Events\NotificationRead;
use Ruvelo\Inbox\Events\NotificationUnread;
use Ruvelo\Inbox\Inbox;
use Ruvelo\Inbox\Models\Notification;

/**
 * Turns inbox activity into InboxChanged broadcasts, when live updates are on.
 */
final class BroadcastInboxChanges
{
    public function sent(NotificationSent $event): void
    {
        if ($event->channel !== 'database' || ! $event->notifiable instanceof Model || ! Inbox::live()) {
            return;
        }

        $stored = $event->response;

        if (! $stored instanceof DatabaseNotification) {
            return;
        }

        $notification = $stored instanceof Notification
            ? $stored
            : (new Notification)->newFromBuilder($stored->getAttributes(), $stored->getConnectionName());

        InboxChanged::dispatch($event->notifiable, 'created', $notification);
    }

    public function changed(NotificationRead|NotificationUnread|NotificationDeleted|AllNotificationsRead $event): void
    {
        if (! Inbox::live()) {
            return;
        }

        [$notifiable, $reason] = match (true) {
            $event instanceof AllNotificationsRead => [$event->notifiable, 'read-all'],
            $event instanceof NotificationRead => [$event->notification->notifiable, 'read'],
            $event instanceof NotificationUnread => [$event->notification->notifiable, 'unread'],
            $event instanceof NotificationDeleted => [$event->notification->notifiable, 'deleted'],
        };

        if ($notifiable instanceof Model) {
            InboxChanged::dispatch($notifiable, $reason);
        }
    }
}
