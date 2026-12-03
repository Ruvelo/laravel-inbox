# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.2.1] - Unreleased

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

[Unreleased]: https://github.com/Ruvelo/laravel-inbox/compare/v1.2.0...HEAD
[1.2.1]: https://github.com/Ruvelo/laravel-inbox/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/Ruvelo/laravel-inbox/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Ruvelo/laravel-inbox/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Ruvelo/laravel-inbox/releases/tag/v1.0.0
