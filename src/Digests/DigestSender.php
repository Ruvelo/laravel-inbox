<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Digests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Ruvelo\Inbox\Events\DigestSent;
use Ruvelo\Inbox\Inbox;
use Ruvelo\Inbox\Models\Digest;
use Ruvelo\Inbox\Models\DigestSubscription;
use Ruvelo\Inbox\Notifications\InboxDigest;

/**
 * Finds the digests that are due and sends them. What `inbox:send-digests` runs.
 */
final class DigestSender
{
    /** @var array<string, int> */
    private const PERIODS = ['daily' => 1, 'weekly' => 7];

    /**
     * Send every digest that's due. One person's failing mail is reported
     * and counted as `failed`; it doesn't stop the others, and that digest
     * is tried again next run.
     *
     * @param  list<string>|null  $frequencies  only these; null for all
     * @param  (callable(DigestSubscription, ?DigestSummary): void)|null  $progress
     * @return array{sent: int, empty: int, missing: int, failed: int}
     */
    public function sendDue(?array $frequencies = null, bool $dryRun = false, ?callable $progress = null, ?Carbon $now = null): array
    {
        $now ??= Carbon::now();
        $frequencies = array_values(array_intersect($frequencies ?? Inbox::digestFrequencies(), Inbox::digestFrequencies()));
        $totals = ['sent' => 0, 'empty' => 0, 'missing' => 0, 'failed' => 0];

        foreach ($frequencies as $frequency) {
            DigestSubscription::query()
                ->where('frequency', $frequency)
                ->where(fn ($query) => $query->whereNull('last_sent_at')->orWhere('last_sent_at', '<=', self::cutoff($frequency, $now)))
                ->chunkById(200, function ($subscriptions) use ($dryRun, $progress, $now, &$totals): void {
                    $notifiables = self::notifiables($subscriptions);

                    foreach ($subscriptions as $subscription) {
                        $notifiable = $notifiables[$subscription->notifiable_type][$subscription->notifiable_id] ?? null;

                        if ($notifiable === null) {
                            $totals['missing']++;

                            continue;
                        }

                        try {
                            $summary = $this->summarise($notifiable, $subscription, $now);

                            if ($summary->isEmpty()) {
                                $totals['empty']++;
                            } else {
                                if (! $dryRun) {
                                    $this->deliver($notifiable, $subscription, $summary);
                                }
                                $totals['sent']++;
                            }
                        } catch (\Throwable $e) {
                            report($e);
                            $totals['failed']++;

                            continue;
                        }

                        if ($progress !== null) {
                            $progress($subscription, $summary->isEmpty() ? null : $summary);
                        }
                    }
                });
        }

        return $totals;
    }

    /**
     * What this person's next digest would say.
     */
    public function summarise(Model $notifiable, DigestSubscription $subscription, ?Carbon $now = null): DigestSummary
    {
        $now ??= Carbon::now();
        $since = $subscription->last_sent_at ?? $now->copy()->subDays(self::PERIODS[$subscription->frequency] ?? 1);

        return Inbox::digest($notifiable, $subscription->frequency, $since, $now);
    }

    /**
     * Mail it, then record it. A failed send records nothing, so the next
     * run tries again.
     */
    public function deliver(Model $notifiable, DigestSubscription $subscription, DigestSummary $summary): Digest
    {
        $notification = new InboxDigest($summary);

        if (method_exists($notifiable, 'notifyNow')) {
            $notifiable->notifyNow($notification, ['mail']);
        }

        $digest = DB::transaction(function () use ($notifiable, $subscription, $summary): Digest {
            $subscription->forceFill(['last_sent_at' => $summary->until])->save();

            return Digest::query()->create([
                'notifiable_type' => $notifiable->getMorphClass(),
                'notifiable_id' => (string) $notifiable->getKey(),
                'frequency' => $summary->frequency,
                'notifications_count' => $summary->total,
                'notification_ids' => $summary->notificationIds(),
                'period_start' => $summary->since,
                'sent_at' => $summary->until,
            ]);
        });

        DigestSent::dispatch($notifiable, $digest);

        return $digest;
    }

    /**
     * A digest is due once its period has (almost) passed since the last
     * one: an hour's slack, so a scheduler that runs a few seconds early
     * doesn't skip a day.
     */
    public static function cutoff(string $frequency, Carbon $now): Carbon
    {
        return $now->copy()->subDays(self::PERIODS[$frequency] ?? 1)->addHour();
    }

    /**
     * Load the people behind a chunk of subscriptions, one query per model type.
     *
     * @param  iterable<DigestSubscription>  $subscriptions
     * @return array<string, array<string, Model>>
     */
    private static function notifiables(iterable $subscriptions): array
    {
        $ids = [];
        foreach ($subscriptions as $subscription) {
            $ids[$subscription->notifiable_type][] = $subscription->notifiable_id;
        }

        $found = [];
        foreach ($ids as $type => $keys) {
            $class = Relation::getMorphedModel($type) ?? $type;

            if (! class_exists($class) || ! is_subclass_of($class, Model::class)) {
                continue;
            }

            foreach ((new $class)->newQuery()->whereKey($keys)->get() as $model) {
                $found[$type][(string) $model->getKey()] = $model;
            }
        }

        return $found;
    }
}
