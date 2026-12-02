<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Digests;

use Illuminate\Support\Carbon;
use Ruvelo\Inbox\Models\Notification;

/**
 * What one digest email says: unread notifications since `$since`,
 * grouped by type (the group with the newest notification first), at most
 * `digests.max_items` of them listed.
 */
final readonly class DigestSummary
{
    /**
     * @param  list<array{type: string, label: string, count: int, notifications: list<Notification>}>  $groups
     */
    public function __construct(
        public string $frequency,
        public ?Carbon $since,
        public Carbon $until,
        public int $total,
        public array $groups,
    ) {}

    public function isEmpty(): bool
    {
        return $this->total === 0;
    }

    /**
     * @return list<Notification>
     */
    public function notifications(): array
    {
        $listed = [];
        foreach ($this->groups as $group) {
            array_push($listed, ...$group['notifications']);
        }

        return $listed;
    }

    /**
     * @return list<string>
     */
    public function notificationIds(): array
    {
        return array_map(fn (Notification $notification): string => (string) $notification->getKey(), $this->notifications());
    }

    /**
     * How many unread notifications it covers but doesn't list.
     */
    public function more(): int
    {
        return max(0, $this->total - count($this->notifications()));
    }

    public function subject(): string
    {
        return $this->total === 1
            ? 'You have 1 unread notification'
            : "You have {$this->total} unread notifications";
    }

    /**
     * "since yesterday", "this past week" and so on, for the intro line.
     */
    public function period(): string
    {
        return match ($this->frequency) {
            'daily' => 'over the last day',
            'weekly' => 'over the last week',
            default => 'since your last digest',
        };
    }

    /**
     * Escape text for a Markdown mail: Blade's {{ }} escapes HTML, this
     * keeps stored titles from turning into links, emphasis or headings.
     */
    public static function markdown(?string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $text));

        return (string) preg_replace('/([\\\\`*_{}\[\]()#+\-.!|~])/', '\\\\$1', $text);
    }
}
