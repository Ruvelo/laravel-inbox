<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\Inbox\Inbox;
use Ruvelo\Inbox\Models\Notification;

/**
 * Broadcast as `inbox.changed` on the person's private channel when their
 * inbox changes: a notification arrived (`created`), or one was read,
 * unread or deleted, or everything was read (`read-all`).
 *
 * Only plain values are kept, so it queues safely even if the
 * notification is deleted before it goes out.
 *
 *     Echo.private('App.Models.User.1').listen('.inbox.changed', (e) => {
 *         e.reason;        // "created", "read", "unread", "deleted", "read-all"
 *         e.unread;        // the new unread count
 *         e.notification;  // {id, type, type_label, title, body, url, icon, actor, created_at}, or null
 *     });
 */
final class InboxChanged implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;

    public string $channel;

    public int $unread;

    /** @var array<string, string|null>|null */
    public ?array $notification = null;

    public function __construct(Model $notifiable, public string $reason, ?Notification $notification = null)
    {
        $this->channel = Inbox::broadcastChannel($notifiable);
        $this->unread = Inbox::unreadCount($notifiable);

        if ($notification !== null) {
            $message = $notification->message();

            $this->notification = [
                'id' => (string) $notification->getKey(),
                'type' => $notification->type,
                'type_label' => Inbox::typeLabel($notification->type, $notification->data),
                'title' => $message->title,
                'body' => $message->body,
                'url' => $message->url,
                'icon' => $message->icon,
                'actor' => $message->actor,
                'created_at' => $notification->created_at?->toIso8601String(),
            ];
        }
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel($this->channel);
    }

    public function broadcastAs(): string
    {
        return 'inbox.changed';
    }

    /**
     * @return array{reason: string, unread: int, notification: array<string, string|null>|null}
     */
    public function broadcastWith(): array
    {
        return [
            'reason' => $this->reason,
            'unread' => $this->unread,
            'notification' => $this->notification,
        ];
    }

    public function broadcastQueue(): ?string
    {
        $queue = config('inbox.live.queue');

        return is_string($queue) && $queue !== '' ? $queue : null;
    }
}
