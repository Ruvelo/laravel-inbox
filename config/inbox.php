<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Routing
    |--------------------------------------------------------------------------
    |
    | The inbox lives under `path` (e.g. /inbox) and its preferences under
    | /inbox/preferences. `middleware` wraps every route. The inbox always
    | needs a signed-in user: guests go to your `login` route if you have
    | one, and get a 403 if you don't (a fresh app, before a starter kit),
    | so you don't need `auth` here. Set `routes` to false to register your
    | own (copy routes/web.php).
    |
    */

    'routes' => true,

    'path' => env('INBOX_PATH', 'inbox'),

    'domain' => null,

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | JSON API
    |--------------------------------------------------------------------------
    |
    | For React, Vue and Inertia front ends. It only ever exposes the signed-
    | in user's own notifications, so it authenticates with the session: keep
    | `web` in the middleware (cookies and CSRF), or use your own guard.
    |
    */

    'api' => [
        'enabled' => (bool) env('INBOX_API', true),
        'prefix' => 'api/inbox',
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | By default the inbox and preferences pages are pages of their own.
    | Name one of your layouts (e.g. `layouts.app`) and they sit inside that
    | layout's `section` (and its `title` section), under your header and
    | above your footer. Their styles go in `head_section` if you name one,
    | else at the top of the page. They take your colours from the --ruvelo-*
    | CSS variables (see the README). The RUVELO_* settings are shared by
    | every Ruvelo package with pages. The older `'layout' => 'layouts.app'`
    | with `'section'` beside it still works as before.
    |
    */

    'layout' => [
        'view' => env('INBOX_LAYOUT', env('RUVELO_LAYOUT')),
        'section' => env('INBOX_SECTION', env('RUVELO_SECTION', 'content')),
        'head_section' => env('INBOX_HEAD_SECTION', env('RUVELO_HEAD_SECTION')),
    ],

    /*
    |--------------------------------------------------------------------------
    | The bell
    |--------------------------------------------------------------------------
    |
    | `<x-inbox::bell />` shows the latest `limit` notifications. It checks
    | the unread count every `poll` seconds while the tab is visible (0 turns
    | polling off). If Laravel Echo is on the page, it also updates the
    | moment a broadcast notification arrives.
    |
    */

    'bell' => [
        'limit' => 6,
        'poll' => 30,
        'echo' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Live updates
    |--------------------------------------------------------------------------
    |
    | When a database notification is stored, or someone reads or deletes
    | one, the inbox broadcasts an `inbox.changed` event on the person's
    | private channel (the one Laravel's own broadcast notifications use,
    | e.g. App.Models.User.{id}), and the bell and inbox page update the
    | moment it arrives, through Laravel Echo. Works with Reverb, Pusher and
    | Ably. Off by default: set INBOX_LIVE=auto to turn it on whenever a
    | real broadcaster is configured (not `null` or `log`), or true to always
    | broadcast. Polling (bell.poll) keeps working either way.
    | `queue` is the queue the broadcast goes on; null uses the default.
    |
    */

    'live' => [
        'enabled' => env('INBOX_LIVE', false),
        'queue' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Digest emails
    |--------------------------------------------------------------------------
    |
    | Off by default. When enabled, the preferences page lets each person
    | choose a daily or weekly email summarising their unread notifications
    | since the last one (never an empty one). `inbox:send-digests` sends
    | them; with `schedule` set to a time (in the inbox's timezone), the
    | package schedules it for you, so you only need Laravel's scheduler
    | running. Set `schedule` to null to schedule the command yourself.
    | `max_items` caps how many notifications one email lists.
    |
    */

    'digests' => [
        'enabled' => (bool) env('INBOX_DIGESTS', false),
        'frequencies' => ['daily', 'weekly'],
        'schedule' => '08:00',
        'max_items' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pruning
    |--------------------------------------------------------------------------
    |
    | Off by default: everything is kept. Set read_after_days to delete
    | notifications read more than that many days ago (unread ones are never
    | deleted), and digests_after_days to delete the record of digest emails
    | sent before then. Once either is set, the package schedules
    | `model:prune` for them daily.
    |
    */

    'prune' => [
        'read_after_days' => env('INBOX_PRUNE_READ_AFTER_DAYS'),
        'digests_after_days' => env('INBOX_PRUNE_DIGESTS_AFTER_DAYS'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate limit
    |--------------------------------------------------------------------------
    |
    | Off by default. Set to "120,1" (requests per minute, per person) or the
    | name of a rate limiter you define, to add `throttle:` to the inbox's
    | routes and its JSON API. Leave room for the bell: it checks the count
    | every bell.poll seconds in each open tab.
    |
    */

    'throttle' => env('INBOX_THROTTLE'),

    /*
    |--------------------------------------------------------------------------
    | Inbox page
    |--------------------------------------------------------------------------
    |
    | Notifications per page. Days are grouped in `timezone`, which defaults
    | to your app's.
    |
    */

    'per_page' => 25,

    'timezone' => null,

    /*
    |--------------------------------------------------------------------------
    | Preferences
    |--------------------------------------------------------------------------
    |
    | The notification types people can switch on and off, keyed by the
    | notification's class (or the alias it returns from inboxType()). Each
    | lists the channels the user may toggle; `defaults` says which start
    | on (all of them, unless you say otherwise) and `required` types are
    | shown but can't be turned off. You can also register them with
    | Inbox::preferences([...]) in a service provider.
    |
    |   App\Notifications\InvoicePaid::class => [
    |       'label' => 'Invoice paid',
    |       'description' => 'When a customer pays one of your invoices.',
    |       'group' => 'Billing',
    |       'channels' => ['mail', 'database'],
    |       'defaults' => ['mail' => false],
    |   ],
    |
    */

    'preferences' => [],

    /*
    |--------------------------------------------------------------------------
    | Channel names
    |--------------------------------------------------------------------------
    |
    | How channels are labelled on the preferences page.
    |
    */

    'channels' => [
        'database' => 'In app',
        'mail' => 'Email',
        'broadcast' => 'Live',
        'digest' => 'Digest',
        'vonage' => 'SMS',
        'slack' => 'Slack',
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | Notifications stay in Laravel's own `notifications` table. The inbox
    | adds {prefix}preferences, and {prefix}digest_subscriptions and
    | {prefix}digests for digest emails. Set
    | `run_migrations` to false if you publish the migrations and run them
    | yourself.
    |
    */

    'notifications_table' => 'notifications',

    'table_prefix' => 'inbox_',

    'run_migrations' => true,

    /*
    |--------------------------------------------------------------------------
    | People
    |--------------------------------------------------------------------------
    |
    | The attribute shown as a person's name, for the page header.
    |
    */

    'user_name_attribute' => 'name',

];
