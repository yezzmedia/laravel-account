# Changelog

All notable changes to `yezzmedia/laravel-account` will be documented in this file.

The format is based on Keep a Changelog and this package follows Semantic Versioning.

## [Unreleased]

### Added

- idempotent package migrations for `users` profile columns, `appearance_theme` preference, `user_notification_preferences` table, `connected_accounts` table, and `personal_access_tokens` table
- `laravel/sanctum` to the package `suggest` section to make the optional API tokens dependency explicit
- standard package files: `README.md`, `CHANGELOG.md`, `phpstan.neon.dist`, `phpunit.xml`, `.gitignore`, `LICENSE` (MIT)
- `NotificationManager` now persists and reads notification preferences through the `user_notification_preferences` table with static defaults as graceful fallback
- `ConnectedAccountManager` now reads linked accounts from the `connected_accounts` table and exposes a `canLink()` helper for UI link protection
- manager-level test coverage: `AccountManagerTest`, `DeviceManagerTest`, `ActivityManagerTest`, `SecurityManagerTest`, `ProfileManagerTest`, `OverviewManagerTest`, `NotificationManagerTest`, `ConnectedAccountManagerTest`, `PrivacyManagerTest`, `ApiTokenManagerTest`
- testbench schema now loads the package migrations through `defineDatabaseMigrations()` so the runtime schema is the source of truth
- `AccountStoreSetup` host-side helper, `AccountConfigPublishedCheck` / `AccountViewsPublishedCheck` / `AccountSchemaReadyCheck` doctor checks, and `PublishAccountConfigInstallStep` / `PublishAccountViewsInstallStep` / `EnsureAccountSchemaReadyInstallStep` install steps
- foundation contracts: `ProvidesDoctorChecks` + `DefinesInstallSteps` are now adopted by `AccountPlatformPackage` (8/8 foundation contracts in total)
- `SupportManager::resolveLinks()` so the support page honors a configurable `config('account.support.links')` value
- `ProfileManager` exposes `initials` to views directly so the page can render the avatar without referencing the manager
- `lang/en/account.php` translation file with brand, navigation, page, and empty-state keys; `AccountServiceProvider::packageBooted()` registers and publishes it under the `laravel-account-translations` tag
- new reusable blade components: `avatar`, `icon-tile`, `status-tile`, `readonly-field`, `progress-bar`

### Changed

- `AccountTestCase::setUp()` no longer manually creates the account-specific columns; the package migrations own the schema and run during `defineDatabaseMigrations()`
- `AccountManager::currentUser()` honors the configured panel guard (`config('account.panel.guard')`)
- `AccountManager::navigation()` reads both the panel path and the navigation labels from `config/account.php` and returns an extra `key` per item
- `SecurityManager` now derives the active login-alert count from its `loginAlerts()` data instead of a hard-coded `3` and exposes a single private `loginAlerts()` source
- `ActivityManager` queries use `getMorphClass()` so morphed Eloquent maps keep working
- `AccountStoreSetup::migrateAccountStore()` runs `migrate` scoped to the package's `database/migrations` path only
- `DeviceManager::decodePayload()` no longer falls back to `@unserialize`; Laravel 10+ stores payloads as JSON
- `AccountPanelProvider` is registered once through `AccountServiceProvider::packageRegistered()` and no longer duplicated in `AccountTestCase::getPackageProviders()`
- surface layout drops the inline `<style>` block and switches all `x-cloak` usages to `x-cloak:important`
- surface layout and page templates use config-driven `account.panel.back_url` for the "back to profile" link and `config('account.panel.path')` for the brand link
- `connected-accounts` page consumes the manager's `linked` flag for provider tiles and renders the correct provider icon
- `notifications` page now consumes the `channels` data from `NotificationManager` for human-readable channel labels
- all 11 concrete page classes are `final` and the unused `contentView()` abstract method has been removed
- `AccountPlatformPackage` drops the dangling `account.preferences.manage` permission (only `account.manage` and `account.privacy.manage` remain)
- icon set adds `github`, `google`, and `apple` provider glyphs; the duplicate `monitor` case is removed
- `empty-state` component now exposes the icon through `<x-slot:icon>` instead of a string-literal prop (the string form silently rendered as text)
- `ConnectedAccountManager::loadAccounts()` now returns the connection date as `connected_at` (the view previously read a non-existent key)

### Security

- removed `@unserialize` from `DeviceManager::decodePayload`; legacy serialized session payloads are now rejected and an explicit test asserts this behavior

### Removed

- `AccountManager::initials()` instance wrapper; callers must use the static `AccountManager::initialsFromName()`
- `ConnectedAccountManager::canLink()` (dead code) and its tests; the linked state is now expressed through `available_providers[].linked`
- `AccountStoreSetup::__construct()` empty constructor
- `AccountPage::contentView()` abstract method and its 11 concrete implementations
- `AccountTestCase` import of `AccountPanelProvider` (the provider is registered through `AccountServiceProvider`)

## [0.2.0] - 2026-06-30

### Changed

- Bumped minimum `yezzmedia/laravel-foundation` dependency to `^0.2`

## [0.1.0] - 2026-06-03

### Added

- foundation-aligned package bootstrap through `AccountPlatformPackage` and `AccountServiceProvider`
- 11 fully styled Filament v5 pages (Overview, Profile, Security, Devices, Activity, Privacy, Notifications, Connected Accounts, API Tokens, Appearance, Support)
- shared surface layout with collapsible sidebar, brand identity, theme toggle, user avatar and mobile menu
- reusable blade components (`hero`, `page-header`, `section-header`, `account-card`, `stat-card`, `badge`, `empty-state`, `icon`)
- per-page managers with explicit `pageData()` contracts:
  - `AccountManager` (profile summary, navigation, initials helper)
  - `OverviewManager` (aggregate page data and stats)
  - `ProfileManager` (identity, details, address, email sections)
  - `SecurityManager` (password, two-factor, recovery codes, security score)
  - `DeviceManager` (session inventory with Laravel 13 json-payload decoding and legacy fallback)
  - `ActivityManager` (Spatie activitylog feed with security categorization and graceful degradation)
  - `NotificationManager` (channel and category preferences)
  - `ConnectedAccountManager` (linked providers)
  - `ApiTokenManager` (Sanctum-backed token inventory with optional-trait guard)
  - `PrivacyManager` (data export and account deletion posture)
  - `AppearanceManager` (theme resolution)
  - `SupportManager` (diagnostics and quick links)
- foundation declarations:
  - 2 permissions (`account.manage`, `account.privacy.manage`)
  - 11 features
  - 19 audit events
  - 12 rate limiters
  - 11 ops modules
- panel provider with Filament v5 surface, 11 pages, login guard and custom surface layout
- package-native Boost skill under `resources/boost/skills/account-package-development/`
