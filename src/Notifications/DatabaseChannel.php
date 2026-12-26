<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Notifications;

use Illuminate\Notifications\Channels\DatabaseChannel as LaravelDatabaseChannel;
use Illuminate\Notifications\Notification;
use Ruvelo\Inbox\Contracts\InboxNotification;
use Ruvelo\Inbox\Inbox;

/**
 * Laravel's database channel, plus: notifications that implement
 * InboxNotification store their toInbox() message with their data, so they
 * need neither toDatabase() nor toArray(). Everything else is untouched.
 */
class DatabaseChannel extends LaravelDatabaseChannel
{
    /**
     * @param  mixed  $notifiable
     * @return array<array-key, mixed>
     */
    protected function getData($notifiable, Notification $notification)
    {
        return $this->withPreferenceKey($notifiable, $notification, $this->inboxData($notifiable, $notification));
    }

    /**
     * @param  mixed  $notifiable
     * @return array<array-key, mixed>
     */
    private function inboxData($notifiable, Notification $notification): array
    {
        if (! $notification instanceof InboxNotification || ! is_object($notifiable)) {
            return parent::getData($notifiable, $notification);
        }

        $data = method_exists($notification, 'toDatabase') || method_exists($notification, 'toArray')
            ? parent::getData($notifiable, $notification)
            : [];

        $message = array_filter($notification->toInbox($notifiable)->toArray(), fn (?string $value): bool => $value !== null);

        return array_merge($data, $message);
    }

    /**
     * A notification whose inboxType() isn't the type Laravel stores (an
     * alias, or databaseType()) records it, so digests and labels find the
     * same preference its via() used.
     *
     * @param  mixed  $notifiable
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function withPreferenceKey($notifiable, Notification $notification, array $data): array
    {
        if (! method_exists($notification, 'inboxType') || array_key_exists(Inbox::KEY, $data)) {
            return $data;
        }

        $key = $notification->inboxType();
        $stored = method_exists($notification, 'databaseType') ? $notification->databaseType($notifiable) : get_class($notification);

        return is_string($key) && $key !== '' && $key !== $stored ? $data + [Inbox::KEY => $key] : $data;
    }
}
