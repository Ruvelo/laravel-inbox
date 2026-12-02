<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Someone who asked for a digest email. No row means no digest.
 *
 * @property int $id
 * @property string $notifiable_type
 * @property string $notifiable_id
 * @property string $frequency daily or weekly
 * @property Carbon|null $last_sent_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class DigestSubscription extends Model
{
    protected $guarded = [];

    protected $casts = [
        'last_sent_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return self::tableName();
    }

    public static function tableName(): string
    {
        return config('inbox.table_prefix', 'inbox_').'digest_subscriptions';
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
