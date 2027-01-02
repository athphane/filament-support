# Filament Support backlog

Keep new behavior opt-in throughout v1. Each package feature needs usage examples and regression tests before release.

## v1.4.0 — Uploads

- [x] **Preserve v1.3.0 behavior.** Keep `SpatieMediaLibraryFileUpload` unchanged. Test disk and visibility selection, field-name collections and the filename boundary at 25 and 26 characters, including with new upload settings present.
- [x] **Implement the new upload fields.** Derive `MediaUpload` directly from Filament’s Spatie field. Verify private and public disks, explicit collections and closures, generated and preserved names, callbacks, limits and field overrides.
- [x] **Implement the presets.** Cover `ImageUpload`, `GalleryUpload`, `DocumentUpload` and `AdditionalDocuments` with shared MIME lists, partial project configuration, validation, file counts and reorderable grids.
- [x] **Verify optional PDF previews.** Test with and without Asmit, including the missing-dependency message and per-field opt-out. Check 400 px previews on desktop and mobile, mixed images and PDFs, reordering, removal and grid reset.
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
- [x] **Release v1.5.0.** [Published on GitHub](https://github.com/athphane/filament-support/releases/tag/v1.5.0) and Packagist after all 12 CI matrix jobs passed.

### Consumer adoption

- [x] **Athfan.** [Merged the migration](https://github.com/athphane/athfan.com/commit/83c40cd) for uploads, category links, search shortcuts, publishing controls and visit charts. All 104 local Filament tests passed.
- [x] **Isles Consulting.** [Merged PR #28](https://github.com/athphane/isles-consulting/pull/28) for resource links, panel shortcuts, column visibility, date and selected-record filters, and publishing controls. All 1,406 CI tests passed.

## v1.6.0 — Opt-in Filament components

- [x] **MultiInfoColumn.** Show two rows, descriptions and related records. Test escaping, nullable relationships, authorization and custom record keys.
- [x] **SlugInput.** Pair with `hasSlugField()`. Test uniqueness on create and edit, including unchanged slugs.
- [x] **Resource actions.** Link to authorized create and edit pages from relation managers. Cover custom parameters and record routing.
- [x] **Timestamps.** Group created and updated entries with relative or absolute display and optional create visibility.
- [x] **ViewOnWebsiteAction.** Choose public or preview links using application callbacks. Test lazy evaluation and label overrides.
- [x] **Release v1.6.0.** [Published on GitHub](https://github.com/athphane/filament-support/releases/tag/v1.6.0) and Packagist after [all 12 Laravel 12 and 13 matrix jobs passed](https://github.com/athphane/filament-support/actions/runs/52950433966).
- [x] **Adopt in Athfan and Isles locally.** Both applications lock v1.6.0. Athfan uses 15 shared components and actions, including signed previews. Isles uses 39, including 11 replacements for its local two-row column. All 317 Athfan and 1,408 Isles tests passed.

## v1.6.1 — Correctness and rendering performance

- [x] **Password whitespace.** Preserve password bytes during validation and submission, including explicit hashing callbacks.
- [x] **Slug uniqueness.** Validate the same trimmed slug that will be stored. Test duplicate and unchanged slugs with whitespace.
- [x] **Enum entries.** Support Filament labels and colors, legacy methods, scalar values and null.
- [x] **Coordinate hydration.** Normalize both coordinate array shapes and preserve zero values in forms and infolists.
- [x] **Resource authorization.** Reuse Filament’s authorization decision within a row render. Retest denied, changed and subsequent records.
- [x] **Website actions.** Keep missing destinations inert and avoid duplicate signed URL generation when rendering.
- [x] **Nested eager loads.** Preserve constrained parent relationships when adding child paths.
- [x] **Description queries.** Omit automatic secondary loads when descriptions replace the row. Preserve explicit application loads.
- [x] **[Benchmark](tests/Benchmarks/README.md).** Compare v1.6.0 and the patch on the same fixtures, recording queries, callback counts and median render times.

## v1.7.0 — Form presets, navigation and developer tools

- [x] **RelationshipSelect.** Default to searchable and preloaded options. Test query constraints, multiple selections and opting out of preloading.
- [x] **StatusTabs.** Build scoped enum tabs with optional counts. [Benchmarked one grouped query against five separate counts](tests/Benchmarks/README.md#v170-status-badges). Verify zero counts, filters and stable keys.
- [x] **Timestamps.** Add placeholders, update-first ordering and individual entry callbacks while preserving existing defaults.
- [x] **MoneyInput.** Support currency prefixes, configurable decimal precision and signed adjustments without changing storage units.
- [x] **Macro tooling.** Distribute IDE and PHPStan declarations for all nine macros. Verify consumer analysis and release contents.
- [x] **MultiInfoColumn.** Allow independent view and edit destinations with opt-in view fallback. Check authorization, missing pages and custom keys.
- [x] **Release v1.7.0.** [Published on GitHub](https://github.com/athphane/filament-support/releases/tag/v1.7.0) and Packagist after [all 12 compatibility jobs passed](https://github.com/athphane/filament-support/actions/runs/53011239057).
- [x] **Consumer adoption.** Migrated both local applications to v1.7.0. Athfan uses four relationship selects. Isles uses 22 relationship selects, seven money inputs, 16 additional timestamp groups, five view fallbacks, grouped project badges and the PHPStan extension. The GST return view now reads the configured currency code without querying the currency table.

## v1.7.1 — Compatibility and edge cases

- [x] **Macro completion.** Keep native methods and package suggestions together and verify PHPStan separately.
- [x] **Exact decimal input.** Add opt-in decimal string handling. Test large amounts, signs, precision, nulls and unchanged defaults.
- [x] **Status badge accuracy.** Match the database's equality rules, preserve scopes and count visible cases in one query. Benchmark the change.
- [x] **Nested relationship titles.** Eager-load nested model paths without overwriting constraints or mistaking JSON keys for relations.
- [x] **Nested resource links.** Keep rows readable when a required parent route parameter is missing. Preserve authorization.
- [x] **Timestamp callbacks.** Supply a consistent entry context for typed placeholders, including group-level access.
- [x] **Release v1.7.1.** All 12 matrix jobs passed. Verified the Packagist archive against the tagged source.

## v1.8.0 — Action appearance defaults

- [x] **Standard actions.** Set icons for nine CRUD and bulk actions and preserve table and group icons where available.
- [x] **Form buttons.** Scope create, create another, save and cancel defaults to resource forms. Avoid unrelated names.
- [x] **Modal footers.** Inherit the trigger icon on submit and set a cancel icon. Respect custom and hidden buttons.
- [x] **Positioning.** Support global, form and modal positions plus fluent iconStart() and iconEnd() overrides.
- [x] **Appearance presets.** Add eight explicit icon presets without changing labels, permissions or behavior.
- [x] **Configuration.** Keep existing defaults, allow opt-in with partial overrides and document migration and regression coverage.
- [x] **Release v1.8.0.** All 12 compatibility jobs passed. Verified the published archive and adoption in Athfan and Isles.

## v1.8.1 — Action icon resolution

- [x] **Central resolver.** Share resolution across standard actions, form actions, modal footers and appearance presets.
- [x] **Filament aliases.** Provide native aliases and test replacement after registration.
- [x] **Rendering context.** Distinguish button groups from dropdowns and table actions on cloned components.
- [x] **Lazy fallbacks.** Avoid unused callbacks and SQL. Respect explicit icon suppression.
- [x] **Override precedence.** Preserve application defaults and individual overrides and document Filament setup order.
- [x] **Scoped caching.** Compare v1.8.0, lazy and cached variants. Check memory, SQL, timing and callback counts without sharing record state.
- [x] **Modal fallback.** Allow an optional submit icon when no trigger icon is available.
- [x] **Release v1.8.1.** Published after the 12 CI jobs passed and the archive was verified.

## v1.9.0 — Reusable table state and record actions

- [x] **Saved table views.** Scope named views by user, panel, tenant and resource. Test stale filters and migration from existing storage.
- [x] **Authorized resource links.** Check pages and policies on every resolution and preserve legacy URL behavior.
- [x] **External links.** Normalize domains and HTTP(S) URLs on text entries and columns. Leave invalid values as plain text.
- [x] **Relationship filters.** Preload searchable options with native relationship constraints, multiple selection and opt-out.
- [x] **Widget selection.** Carry selected IDs alongside native table state without rebuilding toolbar actions.
- [x] **Notification actions.** Serialize record links with policy checks, explicit URLs and overridable presentation.
- [x] **Activity relations.** Display optional causer and subject links without requiring an activity log dependency.
- [x] **Avatar uploads.** Keep private visibility, image type restrictions and per-field overrides.
- [x] **Benchmark and validate.** Recorded [all eight benchmarks](tests/Benchmarks/README.md) and verified the package with Pest, Pint and PHPStan.
- [ ] **Release v1.9.0.** Verify the compatibility matrix and release archive before publication.

## Dependency maintenance

- [x] **Review Composer advisories.** Audited all three lockfiles with and without development dependencies on 2026-12-30. The package lockfile is local only. Both applications used filament-support v1.5.0 at the time.
- [x] **Patch critical dependencies locally.** Updated [Livewire to 4.4.14](https://github.com/livewire/livewire/security/advisories/GHSA-cj62-77f8-5j8p) in all three checkouts and [Symfony PSR HTTP Message Bridge to 8.2.3](https://symfony.com/cve-2026-149647) in Isles. Composer reported zero critical advisories in all three lockfiles. The package excludes affected Livewire releases.
- [x] **Publish the Livewire constraint.** v1.5.1 excludes affected Livewire versions. Both applications deployed the critical fixes directly.
- [x] **Triage remaining advisories.** Updated the local package lockfile for egulias/email-validator, league/commonmark, nette/php-generator and openspout/openspout. Composer found no remaining advisories. The lockfile is ignored, so downstream applications need their own lockfile updates.
- [x] **Roll out the remaining application fixes.** Verified filament-support v1.5.1 deployments on Athfan (`6189a9b`) and Isles (`7d6e2c2`). On 2026-12-31, `composer audit --no-dev` on each server reported only the newly published OpenSpout advisory.
- [x] **Deploy the OpenSpout patch.** Verified OpenSpout 4.33.3 for [GHSA-2fvc-2hc6-3v92](https://github.com/openspout/openspout/security/advisories/GHSA-2fvc-2hc6-3v92) on Athfan (`5d89ee1`) and Isles (`24714c7`). On 2026-12-31, `composer audit --no-dev` reported zero advisories for installed packages on both servers.

## Deferred until a major release is justified

- [ ] Audit downstream usage before removing legacy upload APIs, renaming public methods, changing existing defaults or dropping supported runtimes. Publish deprecation guidance and a tested migration path first.
