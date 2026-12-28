# Filament Support backlog

The minor versions below are targets. Keep new behavior opt-in throughout v1. Each package feature needs usage examples and regression tests before release.

## v1.4.0 — Uploads

- [x] **Preserve v1.3.0 behavior.** Keep `SpatieMediaLibraryFileUpload` unchanged. Test disk and visibility selection, field-name collections and the filename boundary at 25 and 26 characters, including with new upload settings present.
- [x] **Implement the new upload fields.** Derive `MediaUpload` directly from Filament’s Spatie field. Verify private and public disks, explicit collections and closures, generated and preserved names, callbacks, limits and field overrides.
- [x] **Implement the presets.** Cover `ImageUpload`, `GalleryUpload`, `DocumentUpload` and `AdditionalDocuments` with shared MIME lists, partial project configuration, validation, file counts and reorderable grids.
- [x] **Verify optional PDF previews.** Test with and without Asmit, including the missing-dependency message and per-field opt-out. Check 400 px previews on desktop and mobile, mixed images and PDFs, reordering, removal and grid reset.
- [ ] **Review dependency advisories.** Composer reported four advisories across `egulias/email-validator`, `league/commonmark` and `nette/php-generator` with and without Asmit. Check patched versions in a clean install, rerun `composer audit` and verify consumer lockfiles.
- [ ] **Release v1.4.0 after validation.** Document adoption and unchanged legacy behavior. Run Pint, PHPStan and Pest, check Laravel 12 and 13 CI, then tag and verify a clean Composer install under the existing `^1.3` constraint.

### Consumer adoption after publication

- [ ] **Isles Consulting.** Replace the temporary path repository and development constraint with the published package. Regenerate the lockfile and verify a clean install without a symlink. Exercise all 11 migrated resources, including private receipts, filename preservation, invalid types, PDF previews and persisted gallery order. Remove redundant local upload fields and preview registration.
- [ ] **Athfan.** Replace the local upload copy with the package’s legacy field first. Check posts, categories, portfolio and tech stack forms against existing media. Adopt new presets per field after checking filenames, collections, MIME types and size limits. Remove the unused local admin URL trait after verifying callers.

## v1.5 — Resource and panel helpers

- [ ] **Filtered resource URLs.** Add `HasFilteredResourceUrls` using Filament’s `filters` alias. Wrap scalar values and preserve explicit multi-select, toggle and custom state. Test destination list hydration. Replace both app helpers and verify Athfan category links and Isles company statistics.
- [ ] **Relation manager visibility.** Extend `hiddenOnRelationManager()` to other column types without overwriting app macros. Test text and image columns, single and multiple managers, ordinary lists and disabled modifiers. Retire Isles’ duplicate registration.
- [ ] **Search shortcuts.** Add an opt-in panel helper for Command+K and Ctrl+K. Test platform suffixes and unknown platforms. Replace both provider snippets without changing SPA or authentication settings.

## v1.6 — Table filters

- [ ] **Date ranges.** Support a single column or a selectable allowlist, inclusive one-sided and two-sided bounds, and removable indicators. Test invalid columns, empty state and existing query constraints. Migrate Isles tables while retaining parity with its MCP queries.
- [ ] **Selected records.** Add table filtering, bulk selection and clear actions compatible with existing `filter_ids` links. Preserve other parameters and authorization scopes. Test UUIDs, custom keys, malformed input and selection limits across Isles invoices, expenses, payments and quotations.

## v1.7 — Forms and widgets

- [ ] **Publishing controls.** Add toggle buttons and configurable select presets accepting application enums. Preserve existing casts, labels and policy defaults. Test draft defaults, both authorization outcomes and editing existing records.
- [ ] **Chart datasets.** Build labels and values from one query result. Test empty data, custom labels and palette overflow. Migrate Athfan visit charts while keeping aggregation and reporting periods in the app.

## Deferred until a major release is justified

- [ ] Audit downstream usage before removing legacy upload APIs, renaming public methods, changing existing defaults or dropping supported runtimes. Publish deprecation guidance and a tested migration path first.
