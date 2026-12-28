# Filament Support backlog

The minor versions below are targets. Keep new behavior opt-in throughout v1. Each package feature needs usage examples and regression tests before release.

## v1.4.0 — Uploads

- [x] **Preserve v1.3.0 behavior.** Keep `SpatieMediaLibraryFileUpload` unchanged. Test disk and visibility selection, field-name collections and the filename boundary at 25 and 26 characters, including with new upload settings present.
- [x] **Implement the new upload fields.** Derive `MediaUpload` directly from Filament’s Spatie field. Verify private and public disks, explicit collections and closures, generated and preserved names, callbacks, limits and field overrides.
- [x] **Implement the presets.** Cover `ImageUpload`, `GalleryUpload`, `DocumentUpload` and `AdditionalDocuments` with shared MIME lists, partial project configuration, validation, file counts and reorderable grids.
- [x] **Verify optional PDF previews.** Test with and without Asmit, including the missing-dependency message and per-field opt-out. Check 400 px previews on desktop and mobile, mixed images and PDFs, reordering, removal and grid reset.
- [ ] **Review dependency advisories.** Composer reported four advisories across `egulias/email-validator`, `league/commonmark` and `nette/php-generator` with and without Asmit. Check patched versions in a clean install, rerun `composer audit` and verify consumer lockfiles.
- [x] **Release v1.4.0.** Published on Packagist after Laravel 12 and 13 CI passed.

### Consumer adoption after publication

- [x] **Isles Consulting uploads.** Migrated 11 resources to the published v1.4.0 package in [PR #27](https://github.com/athphane/isles-consulting/pull/27).

## v1.5.0 — Shared Filament helpers

- [x] **Filtered resource URLs.** Map scalar and explicit filter states to Filament’s `filters` alias and test list hydration.
- [x] **Relation manager visibility.** Support any table column and preserve application macros.
- [x] **Search shortcuts.** Opt in per panel with a platform-specific hint.
- [x] **Date ranges.** Support one column or an allowlist, inclusive boundaries and removable indicators.
- [x] **Selected records.** Support `filter_ids` links, bulk selection, clearing and scoped queries with custom keys and UUIDs.
- [x] **Publishing controls.** Support application enums, toggle buttons, select presets and policy defaults.
- [x] **Chart datasets.** Consume counts once and support custom labels and cycling palettes.

### Consumer follow-up

- [ ] **Athfan.** Adopt the published package, replace duplicate uploads and resource helpers, verify category links, search, publication defaults and visit charts. Preserve existing media and application rules.
- [ ] **Isles Consulting.** Migrate resource links, panel shortcuts and relation manager visibility. Replace local date and ID filters while retaining MCP query parity and old links. Verify company statistics and invoice, expense, payment and quotation lists.

## Deferred until a major release is justified

- [ ] Audit downstream usage before removing legacy upload APIs, renaming public methods, changing existing defaults or dropping supported runtimes. Publish deprecation guidance and a tested migration path first.
