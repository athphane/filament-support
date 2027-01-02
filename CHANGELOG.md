# Changelog

All notable changes to `filament-support` will be documented in this file.

## v1.9.0 - 2027-01-03

- Save named table views with optional storage and restore validated state within user, panel, tenant and resource boundaries.
- Sync selected record filters with page widgets and add searchable, preloaded relationship filters.
- Resolve authorized view and edit links for records and notification buttons.
- Add external links to text columns and entries, plus activity relation sections with optional log links.
- Add private avatar uploads that preserve the configured image allowlist.

## v1.8.1 - 2027-01-01

- Resolve icons according to the rendered action view, including button groups and table dropdowns.
- Support 23 native Filament aliases and preserve application icon overrides on standard single actions.
- Resolve modal fallbacks lazily and add the optional `actions.modals.submit_fallback` icon.
- Cache preset settings and reusable callbacks within each request. Keep alias changes and record-specific icons live.

## v1.8.0 - 2027-01-01

- Opt into standard action, resource form and modal footer icons with `actions.enabled`. Existing installations keep the current Create and Delete icons and trailing position.
- Customize individual icons and positions through partial configuration, with separate controls for forms and modals.
- Add `iconStart()`, `iconEnd()` and eight explicit `appearance()` presets for actions, including IDE and PHPStan support.

## v1.7.1 - 2027-01-01

- Offer optional `Ide` component subclasses for macro completion alongside native methods. Remove any manual PHP indexing of the PHPStan stub.
- Add `MoneyInput::preserveDecimals()` to preserve exact decimal strings through form submission.
- Match status badge counts to tab filters under case-insensitive database comparisons in one query.
- Eager-load nested relationship titles in `MultiInfoColumn` while retaining query constraints.
- Show plain text for related resources when a required parent route parameter is unavailable.
- Resolve typed timestamp placeholder callbacks with a `TextEntry` when reading the group placeholder.

## v1.7.0 - 2026-12-31

- Add searchable, preloaded `RelationshipSelect` fields and `MoneyInput` with configurable currency prefixes, decimal scale and signed values.
- Generate enum-based list tabs with optional grouped badge counts using `StatusTabs`.
- Customize timestamp placeholders, order and individual entries, and choose authorized view or edit destinations per `MultiInfoColumn` row.
- Ship PHPStan and IDE declarations for nine Filament macros.

## v1.6.2 - 2026-12-31

- Restore the panel’s primary color for linked relationship names and icons in `MultiInfoColumn`. Descriptions and unlinked rows keep their neutral styling.

## v1.6.1 - 2026-12-31

- Preserve whitespace in password fields. Ordinary text fields now trim before validation and storage, so slug uniqueness checks use the stored value. Use `trim(false)` on fields where spaces matter.
- Support Filament and legacy enum labels and colors, and accept both coordinate array formats without losing zero values.
- Reuse authorization checks during table rendering. Generate preview URLs once per render and disable links with missing or invalid destinations.
- Preserve eager-loading constraints on nested relationships and skip loading the secondary relationship when a description takes its place.

## v1.6.0 - 2026-12-31

- Show two lines of text or linked relationships with `MultiInfoColumn`.
- Add `SlugInput` for record-aware uniqueness and `Timestamps` for paired creation and update entries.
- Open resource pages with `CreateResourceAction` and `EditResourceAction`. Switch between public and preview links with `ViewOnWebsiteAction`.

## v1.5.1 - 2026-12-31

- Exclude Livewire 4.3.2 through 4.4.13 in Composer. Applications on affected versions should upgrade to Livewire 4.4.14 or later. See the [Livewire security advisory](https://github.com/livewire/livewire/security/advisories/GHSA-cj62-77f8-5j8p).
- Raise minimum versions for development tools. Laravel 12 and 13 remain supported.

## v1.5.0 - 2026-12-29

- Generate filtered resource links, apply panel search shortcuts and use `hiddenOnRelationManager()` on any table column.
- Filter tables by inclusive date ranges or share selected records using `filter_ids`.
- Use application enums with publishing selects and toggle buttons. Existing selects retain their policy defaults.
- Build a Chart.js dataset from a single iterable of counts with optional label formatting and cycling colors.

## v1.4.0 - 2026-12-29

- Add `MediaUpload` with explicit collection support, disk-based visibility, Filament filename generation and a configurable 10 MiB limit. Existing `SpatieMediaLibraryFileUpload` fields retain their v1.3 behavior.
- Add `ImageUpload`, `GalleryUpload`, `DocumentUpload` and `AdditionalDocuments` with shared MIME lists and project defaults.
- Add opt-in PDF previews through the optional `asmit/filament-upload` ^2.0 package. See [Media Library uploads](README.md#media-library-uploads).

## v1.3.0 - 2026-12-28

- Update Filament and its Media Library plugin to ^5.12.7 and Laravel Package Tools to ^1.93.3.
- Test Laravel 12 and 13 with Testbench 10 and 11. Laravel 11 users should stay on v1.2.0.
- Preserve saved latitude and longitude arrays when loading forms and infolists.
- Use Filament’s live-on-blur API for slug updates.

## v1.0.0 - 2026-02-25

### Features

- Filament component modifiers for Forms, Actions, Tables, Infolists, and Summarizers
- Configurable modifiers via config file (enable/disable individually)
- Auto-registration in service provider

### Forms Components

- `Coordinate` - Google Maps coordinate picker with drag-and-drop
- `PublishStatusSelect` - Status selection dropdown for draft/pending/published/rejected
- `SpatieMediaLibraryFileUpload` - Media library file upload with visibility config

### Infolists Components

- `CoordinateMap` - Read-only coordinate map display

### Enums

- `PublishStatuses` - Enum with color, icon, and label support for content status

### Traits

- `FilamentAdminUrls` - Generate admin URLs for model records

### Configuration

Added `config/filament-support.php` with modifier toggles:

- `modifiers.forms`
- `modifiers.actions`
- `modifiers.tables`
- `modifiers.infolists`
- `modifiers.summarizers`

All default to `true` and can be disabled via environment variables or config.

### Bug Fixes

- Fixed `hiddenOnRelationManager` loop logic to properly check all relation managers
- Added null safety for enum macros
- Removed dependency on undefined `settings()` helper
