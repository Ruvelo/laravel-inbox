<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Console;

use Illuminate\Console\Command;
use Ruvelo\Inbox\Digests\DigestSender;
use Ruvelo\Inbox\Digests\DigestSummary;
use Ruvelo\Inbox\Inbox;
use Ruvelo\Inbox\Models\DigestSubscription;

class SendDigests extends Command
{
    protected $signature = 'inbox:send-digests
        {--frequency=* : Only daily or weekly digests}
        {--dry-run : Show who would get one, without sending or recording anything}';

    protected $description = 'Email each person who asked for one a digest of their unread notifications';

    public function handle(DigestSender $sender): int
    {
        if (! Inbox::digestsEnabled()) {
            $this->components->warn('Digests are off: set inbox.digests.enabled (INBOX_DIGESTS=true) to send them.');

            return self::SUCCESS;
        }

        $only = array_values(array_filter(array_map('strval', (array) $this->option('frequency'))));
        $unknown = array_diff($only, Inbox::digestFrequencies());

        if ($unknown !== []) {
            $this->components->error('Unknown frequency: '.implode(', ', $unknown).'. Use '.implode(' or ', Inbox::digestFrequencies()).'.');

            return self::INVALID;
        }

        $dryRun = (bool) $this->option('dry-run');

        $totals = $sender->sendDue($only === [] ? null : $only, $dryRun, function (DigestSubscription $subscription, ?DigestSummary $summary): void {
            if ($summary !== null && $this->output->isVerbose()) {
                $this->line("  {$subscription->notifiable_type} #{$subscription->notifiable_id}: {$summary->total} unread ({$subscription->frequency})");
            }
        });

        $verb = $dryRun ? 'Would send' : 'Sent';
        $this->components->info("{$verb} {$totals['sent']} ".($totals['sent'] === 1 ? 'digest' : 'digests')
            .", skipped {$totals['empty']} with nothing unread".($totals['missing'] > 0 ? ", {$totals['missing']} whose notifiable is gone" : '').'.');

        if ($totals['failed'] > 0) {
            $this->components->error("{$totals['failed']} ".($totals['failed'] === 1 ? 'digest' : 'digests').' failed and will be retried next run (see the log).');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
