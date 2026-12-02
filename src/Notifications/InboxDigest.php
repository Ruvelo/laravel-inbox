<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;
use Ruvelo\Inbox\Digests\DigestSummary;

/**
 * The digest email. Mail only: it's never stored in the inbox itself.
 * Publish the views (`inbox-views`) to change `inbox::mail.digest`.
 */
class InboxDigest extends Notification
{
    public function __construct(public readonly DigestSummary $summary) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->summary->subject());

        // The package's own Markdown template (what ->markdown() sets; the
        // `inbox::` view namespace is only registered at runtime).
        $mail->markdown = 'inbox::mail.digest';
        $mail->viewData = [
            'summary' => $this->summary,
            'inboxUrl' => Route::has('inbox.index') ? route('inbox.index', ['filter' => 'unread']) : url('/'),
            'preferencesUrl' => Route::has('inbox.preferences') ? route('inbox.preferences') : null,
            'openRoute' => Route::has('inbox.open'),
        ];

        return $mail;
    }
}
