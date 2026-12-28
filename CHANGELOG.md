# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.4.0] - 2026-12-28

### Added

- The pages can sit inside your own layout, in your colours, with no views to publish: `INBOX_LAYOUT` and `INBOX_SECTION` (or the shared `RUVELO_LAYOUT` and `RUVELO_SECTION`) name your layout and its section, `INBOX_HEAD_SECTION` puts the styles in your `<head>`, and the `--ruvelo-*` CSS variables carry your colours, font and radius. The bell takes the same variables when you set them. Without them nothing changes, and the older `'layout' => 'layouts.app'` setting works as before.

### Changed

- An unread item's class is `inbox-unread` instead of `is-unread`, so every class the bell and the pages use starts with `inbox-` and your own styles for common names don't reach them. Views you published keep working: they carry their own copy of the styles.

## [1.3.0] - 2026-12-26

Nothing changes until you set something.

### Added

- **Translations**: every string of the bell, the inbox and preferences pages, their notices, the JSON API's errors and the digest email goes through `inbox::inbox`; `php artisan vendor:publish --tag=inbox-lang` to translate them. Channel labels go through the app's JSON translations. English is unchanged.
- **Pruning**, opt-in: `prune.read_after_days` deletes notifications read more than that many days ago, `prune.digests_after_days` the `inbox_digests` rows sent before then. Both models are `MassPrunable`; once either is set, the package schedules `model:prune` for them daily. Off (null) by default.
- **Rate limit**, opt-in: `throttle` (`INBOX_THROTTLE`, e.g. `120,1` or a named limiter) adds `throttle:` to the pages and the JSON API. Off by default.
- `<x-inbox::bell>`'s `label` defaults to "Notifications" in the app's language.

## [1.2.2] - 2026-12-26

### Fixed

- Digests and type labels now follow a notification's `inboxType()` (an alias shared by several notifications) and notifications stored under a `databaseType()`, like sending already did. Before, a type switched off under its alias still showed up in digests. The database channel records the key with the data (`inbox_type`) when it differs from the stored type; older rows fall back to the class's own `inboxType()`.
- One digest whose mail throws no longer stops the run for everyone after it. It's reported, counted as `failed`, retried next run, and `inbox:send-digests` exits with a failure.
- Queued notifications check the person's choice again when they're sent (`shouldSend()` on `RespectsInboxPreferences`), so switching a channel off while one waits in the queue is respected.
- A presenter that throws (an old row missing a key it expects) is reported and falls back to the stored title, instead of breaking the bell on every page.
- On PostgreSQL, an id that isn't a UUID is a 404 instead of a database error.
- Filtering by a type you have none of shows an empty list, in the page and the JSON API, instead of everything.
- A link prefetch (`Sec-Purpose`, `Purpose`, `X-Sec-Purpose` or `X-Moz: prefetch`) of `/inbox/{id}/open` no longer marks the notification read.
- The JSON API's read-all returns the real unread count instead of `0`.
- URLs with control characters are dropped: browsers strip tabs, so `"/\t/evil.example"` would have become `//evil.example`.
- The inline styles and scripts carry Laravel's Vite CSP nonce when the app sets one.
- Config preference types are built once instead of on every label lookup.

### Changed

- README: the unread count's index, an optional index and rate limit for large inboxes, and how aliases, queued notifications and failed digests behave.
- CI runs the suite on MySQL 8.4, MariaDB 11 and PostgreSQL 17 too.

## [1.2.1] - 2026-12-03

### Changed

- Live updates are now opt-in: `inbox.live.enabled` (`INBOX_LIVE`) defaults to `false` instead of `auto`, so an app that already broadcasts no longer starts queueing inbox broadcasts on upgrade. Set `INBOX_LIVE=auto` (on whenever a real broadcaster is configured) or `true` to turn them on. Configs published in 1.2.0 keep `auto` until edited.
- README: shorter and simpler. A Quick start, a short list of what you get, and each optional feature (live updates, digests) with how to switch it on; the detailed docs, the configuration reference and upgrading notes follow.

## [1.2.0] - 2026-12-03

### Added

- Live updates: when a notification is stored through the `database` channel, or one is read, unread or deleted, or everything is marked read, an `InboxChanged` event is broadcast as `inbox.changed` on the person's private channel (the one Laravel's broadcast notifications use), with the new unread count and, for new ones, the message. Works with Reverb, Pusher and Ably. `inbox.live.enabled` (`INBOX_LIVE`) is `auto` by default: on when a real broadcaster is configured. `inbox.live.queue` picks the queue.
- The bell listens for `inbox.changed` through Laravel Echo and updates its badge and list at once; the inbox page shows a "new notifications" banner. Polling stays as the fallback.
- Digest emails, off until `inbox.digests.enabled` (`INBOX_DIGESTS`): people choose Off, Daily or Weekly on the preferences page (and through the JSON API's `digest` field). `inbox:send-digests` (scheduled daily at `inbox.digests.schedule`, 08:00, unless set to null; `--frequency`, `--dry-run`) emails one phone-friendly Markdown summary of the unread notifications since the last digest, grouped by type and capped at `inbox.digests.max_items`, with a link to the inbox. Empty digests are never sent. Per-type preferences are respected through an optional `digest` channel, else the `database` one.
- Two tables, `inbox_digest_subscriptions` and `inbox_digests` (what each digest listed), in a new additive migration.
- `Inbox::live()`, `digestsEnabled()`, `digestFrequencies()`, `digestFrequency()`, `setDigestFrequency()` and `digest()`; the `DigestSummary` value object, the `InboxDigest` notification, the `Digest` and `DigestSubscription` models, and the `DigestSent` event.
- README: live updates and digest setup, integrations and upgrading notes.

### Changed

- CI tests PHP 8.5 too, and runs weekly; Dependabot opens one grouped pull request per ecosystem a month.

## [1.1.0] - 2026-10-08

### Added

- Laravel Boost guidelines in `resources/boost/guidelines/core.blade.php`: `php artisan boost:install` offers them to apps that use Laravel Boost, so AI coding agents use the package the intended way.

## [1.0.0] - 2026-10-08

First release.

### Added

- Works on Laravel's own `database` notification channel and `notifications` table: existing notifications show up unchanged.
- `<x-inbox::bell />`: unread badge (99+ cap), a dropdown with the latest notifications, mark all as read, view all. A plain link without JavaScript; with it, an accessible dropdown, background read marks, a polled unread count that pauses in hidden tabs, and live updates over Laravel Echo when it's on the page.
- The inbox page: All and Unread tabs, grouped by day in the app's timezone, filter by type, mark read or unread, delete, mark all as read, pagination and empty states. Opening an item marks it read and follows its link through a redirect.
- Preferences page and storage: per type and channel, with labels, descriptions, groups, defaults and required types.
- `RespectsInboxPreferences` trait for filtering channels in `via()`.
- Presentation by convention (`title`, `body`, `url`, `icon`, `actor`), the `InboxNotification` contract with `toInbox()`, `Inbox::present()` presenters, and a humanised class name as the fallback.
- Session-authenticated JSON API for notifications and preferences.
- PHP API: `Inbox::unreadCount()`, `latest()`, `query()`, `find()`, `markRead()`, `markUnread()`, `markAllRead()`, `delete()`, `message()`, `present()`, `preferences()`, `wants()`, `filterChannels()`, `preferencesFor()`, `updatePreferences()`.
- `NotificationRead`, `NotificationUnread`, `AllNotificationsRead`, `NotificationDeleted` and `PreferencesUpdated` events; `UnknownPreference`, `RequiredPreference` and `InvalidPreferenceType` exceptions.
- `Notification::factory()` for tests in host apps.
- Guests are sent to the login page, or get a 403 in apps without one, never a 500.
- Ruvelo house style UI: light and dark, scoped styles, no build step, themable through CSS variables, and the option to use the app's own layout.

[Unreleased]: https://github.com/Ruvelo/laravel-inbox/compare/v1.4.0...HEAD
[1.4.0]: https://github.com/Ruvelo/laravel-inbox/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/Ruvelo/laravel-inbox/compare/v1.2.2...v1.3.0
[1.2.2]: https://github.com/Ruvelo/laravel-inbox/compare/v1.2.1...v1.2.2
[1.2.1]: https://github.com/Ruvelo/laravel-inbox/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/Ruvelo/laravel-inbox/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Ruvelo/laravel-inbox/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Ruvelo/laravel-inbox/releases/tag/v1.0.0
