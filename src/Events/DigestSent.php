<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\Inbox\Models\Digest;

/**
 * Fired after a digest email went out and was recorded.
 */
final class DigestSent
{
    use Dispatchable;

    public function __construct(
        public readonly Model $notifiable,
        public readonly Digest $digest,
    ) {}
}
