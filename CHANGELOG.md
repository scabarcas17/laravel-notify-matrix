# Changelog

All notable changes to `laravel-notify-matrix` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.2.0] - 2026-12-22

Minor release: default policies with clear names, UUID and ULID keys, a
working preference cache, and other listeners can stop a notification. One
breaking change: `opt_in` and `opt_out` no longer exist.

### Breaking Changes

- **`default_policy` takes `enabled` or `disabled`.** The old values did the opposite of what their names mean: `opt_in` sent until the user turned the channel off, so a marketing group set to `opt_in` went out without consent, and `opt_out` waited for the user to turn it on. Both now throw an `InvalidDefaultPolicyException`. To keep the behaviour you had, replace `opt_in` with `enabled` and `opt_out` with `disabled`. If you wrote `opt_in` to ask for consent first, use `disabled`.

### Added

- **`model_morph_key_type` config option.** The migration created an integer `notifiable_id`, so on MySQL a model with UUID or ULID keys could not save a preference and, without strict mode, its id was cut to the leading digits and shared with other users. Set the option to `uuid` or `ulid` before running the migration. The default, `null`, creates the same column as before. If you published the migration with 0.1, publish it again with `--force`: the old file does not read the option.

### Changed

- **Group and channel names are compared exactly on every database.** MySQL ignored case when it looked up a stored preference.
- **The `group` and `channel` columns hold 191 characters instead of 255.** With a UUID or ULID key, the unique index does not fit in the 3072 bytes MySQL allows, so the migration failed even for applications that call `Schema::morphUsingUuids()`. Tables that already exist are not touched.

### Fixed

- **The `cache` options did nothing.** Every channel of every recipient cost a query. The stored preferences of each notifiable are now cached, and any change made through the trait or the `NotificationPreference` model clears them. Notifying 20 people on two channels takes 20 queries with an empty cache and none after that, instead of 40 every time. The `database` cache driver is skipped, because reading the cache table costs the query it would save.
- **Listeners registered after the package's could not stop a notification.** The package answered `true` to `NotificationSending` when the user wanted the channel, and Laravel stops asking at the first answer. It now answers `false` to stop a channel and nothing otherwise.

## [0.1.0] - 2026-05-28

### Added

- `HasNotificationPreferences` trait exposing `wants`, `setPreference`, `enable`, `disable`, `getPreferences`, `getPreferencesForGroup`, `clearPreferences`, and a `preferences` morph relation.
- `#[NotificationGroup]` attribute for declarative group assignment on notification classes.
- `class_map` config entry for mapping notifications that cannot be annotated.
- Per-group `default_policy` (`opt_in` / `opt_out`) with global fallback.
- `forced` channels per group that bypass stored preferences.
- `EnforcePreferences` listener that filters channels at dispatch time via the `NotificationSending` event.
- `PreferenceRepository` and `GroupResolver` contracts with default Eloquent and attribute-based implementations.
- Publishable config and migration.
