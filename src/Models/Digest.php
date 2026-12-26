<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A digest email that was sent, and what it listed.
 *
 * @property int $id
 * @property string $notifiable_type
 * @property string $notifiable_id
 * @property string $frequency
 * @property int $notifications_count every unread notification it covered
 * @property list<string> $notification_ids the ones it listed (up to digests.max_items)
 * @property Carbon|null $period_start
 * @property Carbon $sent_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Digest extends Model
{
    use MassPrunable;

    protected $guarded = [];

    protected $casts = [
        'notifications_count' => 'integer',
        'notification_ids' => 'array',
        'period_start' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return self::tableName();
    }

    public static function tableName(): string
    {
        return config('inbox.table_prefix', 'inbox_').'digests';
    }

    /**
     * inbox.prune.digests_after_days, or null when the record is kept.
     */
    public static function pruneAfterDays(): ?int
    {
        $days = config('inbox.prune.digests_after_days');

        return is_numeric($days) && (int) $days > 0 ? (int) $days : null;
    }

    /**
     * For model:prune: digests sent more than inbox.prune.digests_after_days
     * ago. Nothing when it isn't set.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $days = self::pruneAfterDays();

        return $days === null
            ? self::query()->whereRaw('1 = 0')
            : self::query()->where('sent_at', '<', Carbon::now()->subDays($days));
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOwnedBy(Builder $query, Model $notifiable): void
    {
        $query->where('notifiable_type', $notifiable->getMorphClass())
            ->where('notifiable_id', (string) $notifiable->getKey());
    }
}
