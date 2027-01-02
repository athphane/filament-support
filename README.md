# Filament Support

[![Latest Version on Packagist](https://img.shields.io/packagist/v/athphane/filament-support.svg?style=flat-square)](https://packagist.org/packages/athphane/filament-support)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/athphane/filament-support/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/athphane/filament-support/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/athphane/filament-support/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/athphane/filament-support/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/athphane/filament-support.svg?style=flat-square)](https://packagist.org/packages/athphane/filament-support)

Helper traits, base component configs, and shared utilities for Filament.

## Installation

Version 1.9 requires PHP 8.3+, Laravel 12 or 13, and Filament 5.12.7 or later in the 5.x series.

You can install the package via composer:

```bash
composer require athphane/filament-support
```

You can publish the config file with:

```bash
php artisan vendor:publish --tag="filament-support-config"
```

## Configuration

The published config file allows you to enable/disable specific modifiers:

```php
// config/filament-support.php

return [
    'modifiers' => [
        'forms' => env('FILAMENT_SUPPORT_MODIFIER_FORMS', true),
        'actions' => env('FILAMENT_SUPPORT_MODIFIER_ACTIONS', true),
        'tables' => env('FILAMENT_SUPPORT_MODIFIER_TABLES', true),
        'infolists' => env('FILAMENT_SUPPORT_MODIFIER_INFOLISTS', true),
        'summarizers' => env('FILAMENT_SUPPORT_MODIFIER_SUMMARIZERS', true),
    ],
];
```

All modifiers are enabled by default.

## Features

### Modifiers

The package provides automatic configuration for Filament components:

- **Forms**: Auto-title labels, trim ordinary text inputs, non-native date pickers, helper icons
- **Actions**: Set icon positions and default icons
- **Tables**: Title case labels, non-native filters, hidden on relation manager macro
- **Infolists**: Title case labels, enum display macro
- **Summarizers**: Default money summarizer

With the forms modifier enabled, ordinary text inputs trim whitespace before validation and storage. Use `->trim(false)` for whitespace-sensitive values. Password fields preserve surrounding whitespace by default. When upgrading, users whose passwords were previously stored trimmed must enter the stored version without those extra spaces. Existing hashes are unchanged.

### Macro autocomplete and static analysis

With `phpstan/extension-installer` enabled, PHPStan loads the package declarations automatically. Otherwise include the extension once in your application’s PHPStan configuration.

```neon
includes:
    - vendor/athphane/filament-support/extension.neon
```

If you previously indexed `stubs/FilamentMacros.stub` as PHP, remove that mapping. This PHPStan file can hide native methods in editors. For completion of both native methods and macros, optionally import a component from the package.

```php
use Athphane\FilamentSupport\Ide\TextInput;

TextInput::make('title')->hasSlugField()->required();
```

The `Ide` namespace provides `Action`, `TextInput`, `Textarea`, `Select`, `TextEntry`, `Tab`, `TextColumn` and `Sum`. These are subclasses. Keep your existing Filament imports if you rely on exact class names or container bindings for those classes. The declarations describe the default configuration. Disabling a modifier removes its runtime macros even if your editor still suggests them.

| Component | Methods |
| --- | --- |
| Action | `iconStart()`, `iconEnd()`, `appearance(ActionAppearance::Download)` |
| Field | `helper('Details')` |
| Select | `enumSelect(MyEnum::class)` for application enums providing `formOptions()` |
| TextInput and Textarea | `autofocusOnCreate()` |
| TextInput | `hasSlugField('slug')` |
| TextEntry | `enum()` |
| Tab | `iconStart()`, `iconEnd()` |
| Column | `hiddenOnRelationManager(Manager::class)` |
| Summarizer | `defaultMoney('USD')` |

### Enum status tabs

```php
use Athphane\FilamentSupport\Support\StatusTabs;

public function getTabs(): array
{
    return StatusTabs::for(ProjectStatuses::class)
        ->countsUsing(fn () => Project::query())
        ->badgeColors()
        ->get();
}
```

Tabs use backed enum values as keys and use Filament labels and icons when available. The unfiltered `all` tab has no count. Use `withAll(false)` to omit it or to allow a case with that key. Customize the column with `column('state')`, and limit cases with `only([...])` or `except([...])` using enum instances. Case order follows the enum declaration.

Omit `countsUsing()` for no count queries. Otherwise supply an ungrouped, unpaginated Eloquent query scoped to the records this user may count, including tenant and soft-delete rules. Counts are independent of the active tab and table filters. Each new `get()` result shares one lazy query with a conditional count per visible case. Counts use the same database equality rules as tab filters, including case-insensitive comparisons. Missing statuses show zero. The callback should produce one row per record, since joins that duplicate records also inflate counts.

### Filtered links and table columns

Add `Athphane\FilamentSupport\Traits\HasFilteredResourceUrls` to a resource or your shared resource base. The helper uses the index page’s `filters` query parameter. Scalars become single-select values. Arrays pass through as the filter’s complete state.

```php
PostResource::getUrlWithFilters([
    'category' => 42,
    'tags' => ['values' => [3, 7]],
    'featured' => ['isActive' => true],
    'created_at' => ['date_from' => '2026-01-01'],
]);
```

With table modifiers enabled, any column can use `hiddenOnRelationManager()`. Pass one manager class or an array. The package preserves an existing column macro with this name.

```php
ImageColumn::make('author.avatar')
    ->hiddenOnRelationManager(PostsRelationManager::class);
```

### Search shortcuts

In a panel provider, call `GlobalSearchShortcuts::apply($panel)` to set Command+K and Ctrl+K bindings for that panel. The search field shows the matching shortcut on macOS, Windows and Linux. Unknown platforms get no hint.

```php
use Athphane\FilamentSupport\Support\GlobalSearchShortcuts;

return GlobalSearchShortcuts::apply($panel)->id('admin');
```

### Date ranges

Use the filter name as the date column or supply a list of allowed column names and labels. Either boundary can be omitted. Both are inclusive and have independent indicators. A selectable range needs a valid column before it filters records.

```php
use Athphane\FilamentSupport\Tables\Filters\DateRangeFilter;

$table->filters([
    DateRangeFilter::make('created_at'),
    DateRangeFilter::make('date_filter')->dateColumns([
        'issued_at' => 'Issued',
        'paid_at' => 'Paid',
    ]),
]);
```

For links to a selectable range, provide `date_filter` (the column), `date_from` and `date_until` inside that filter’s state. Use calendar dates such as `2026-01-01`.

### Filter by selected records

Add this trait to an Eloquent resource’s list page. It registers the `filter` bulk action and the `clear-filter-ids` toolbar action. Remove any previous actions with those names and any duplicate request-based ID scope.

```php
use Athphane\FilamentSupport\Tables\Concerns\HasSelectedRecordsFilter;
use Filament\Resources\Pages\ListRecords;

class ListInvoices extends ListRecords
{
    use HasSelectedRecordsFilter;

    protected static string $resource = InvoiceResource::class;
}
```

Select rows and choose **Filter selected records** to share a link such as `?filter_ids=12,34`. The existing resource query and table filters still apply. Clearing the selection removes just the ID restriction. Malformed or oversized selections return no rows. The default limit is 100 keys. Override `protected function getSelectedRecordsFilterLimit(): int` to adjust it. Account for URL length when using UUIDs.

### Selected records in widgets

On a list page, use both `HasSelectedRecordsFilter` and `Athphane\FilamentSupport\Tables\Concerns\ExposesFilteredTableToWidgets`. On its widget, use the following trait. These traits include Filament’s native widget bridge, so remove the original `ExposesTableToWidgets` and `InteractsWithPageTable` imports and any manual `filterIds` forwarding.

```php
use Athphane\FilamentSupport\Widgets\Concerns\InteractsWithFilteredPageTable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InvoiceStats extends StatsOverviewWidget
{
    use InteractsWithFilteredPageTable;

    protected function getTablePage(): string
    {
        return ListInvoices::class;
    }

    protected function getStats(): array
    {
        return [Stat::make('Invoices', $this->getPageTableQuery()->count())];
    }
}
```

The widget keeps the page’s existing query, filters and searches. It applies the same ID limit and validation without adding toolbar actions to the reconstructed table.

### Saved table views

Add `Athphane\FilamentSupport\Tables\Concerns\HasSavedTableViews` to a list page and include `$this->savedViewsAction()` in its header actions. Users can save named filters, searches, sorting, page size and the active tab. Restoring a view clears selected records. See the [setup and skeleton migration guide](SAVED_VIEWS.md) for the optional table, custom model and ownership rules. No migration runs automatically.

### Chart datasets

Pass the result of one grouped query to `ChartData` in your widget’s `getData()`. Labels and counts stay in input order. Background and border palettes cycle independently. Omit `palette()` to keep Chart.js defaults.

```php
use Athphane\FilamentSupport\Support\Charts\ChartData;

return ChartData::fromCounts(['desktop' => 20, 'mobile' => 31])
    ->label('Visits')
    ->formatLabelsUsing(fn (string $label) => str($label)->title())
    ->palette(['#2563eb', '#16a34a'])
    ->toArray();
```

### Two-row table columns

```php
use Athphane\FilamentSupport\Tables\Columns\MultiInfoColumn;

MultiInfoColumn::make('client_id')
    ->relationships('client', 'project')
    ->titleAttributes('name', 'code')
    ->wrap();

MultiInfoColumn::make('title')
    ->rowTwo(fn ($record) => $record->excerpt);
```

The relationship preset loads two to-one relationships and links each title to its authorized edit page in the current panel. Without an accessible edit page the title remains plain text. This also applies when the page requires a parent route parameter the column cannot supply.

Use `->titleAttributes('company.name', 'code')` to display the client’s company name. The column eager-loads nested relationships and respects existing query constraints. It stops at JSON attributes, accessors and polymorphic `MorphTo` relationships. Configure deeper polymorphic loads in the table query.

For custom rows, the primary value defaults to the column state. Use `rowOne()` to replace it and `description()` to take precedence over `rowTwo()`. Strings are escaped. Only pass trusted markup as `Htmlable`.

Choose destinations per relationship. Both rows default to edit. Use `null` to disable a link. The optional fallback tries an authorized view page when editing is unavailable. A view-only destination never redirects to edit. Custom resource pages require application-specific links.

```php
MultiInfoColumn::make('client_id')
    ->relationships('client', 'project')
    ->relationshipPages('view', 'edit')
    ->viewWhenEditDenied();
```

### Action icons and positioning

The actions modifier places icons after labels and adds a plus to Create and an outlined trash icon to Delete. Existing installations keep those defaults. To enable the expanded preset, add `'actions' => ['enabled' => true]` at the top level of `config/filament-support.php`. Leave `modifiers.actions` enabled.

You can override individual settings without copying the entire preset. For example, this changes the save icon and places modal icons before the label.

```php
use Filament\Actions\EditAction;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;

return [
    'actions' => [
        'enabled' => true,
        'icon_position' => IconPosition::After,
        'icons' => [EditAction::class => Heroicon::OutlinedPencilSquare],
        'forms' => ['save' => Heroicon::ArrowDownOnSquareStack],
        'modals' => ['icon_position' => IconPosition::Before],
    ],
];
```

- **Standard actions** use outlined icons for Create, Edit, View, Delete, Restore, Force Delete and the corresponding three bulk deletion and restoration actions. The map matches these nine concrete Filament classes. Table and grouped icons take precedence where Filament supplies them. Set an icon map entry to `null` to keep Filament’s own behavior.
- **Resource forms** use `create` (plus), `create_another` (plus circle), `save` (check) and `cancel` (X). These apply to native CreateRecord and EditRecord footer actions. A relocated create or save button also qualifies when it submits the matching form. Set a key to `null` to skip its icon.
- **Modal footers** inherit the trigger icon on submit and use an X for cancel. Disable inheritance with `modals.inherit_action_icon` set to `false`, or clear `modals.cancel` with `null`. An explicit `modalSubmitAction()` or `modalCancelAction()` callback replaces that button’s preset, including its position. Hidden and extra buttons retain their behavior.
- **Position** follows `actions.icon_position` even with the expanded preset disabled. The `forms` and `modals` sections each accept their own `icon_position` and `enabled` settings. Set either section’s `enabled` to `false` to skip that section. Filament controls layout in dropdown menus.

With the actions modifier active, use these shortcuts independently of the expanded preset.

```php
use Athphane\FilamentSupport\Enums\ActionAppearance;
use Filament\Actions\Action;
use Filament\Actions\EditAction;

EditAction::make()->iconStart();

Action::make('downloadReport')
    ->appearance(ActionAppearance::Download)
    ->iconEnd()
    ->url('/reports/download');
```

Choose from `Download`, `OpenExternal`, `Print`, `SendEmail`, `Refresh`, `Archive`, `Revoke` and `Preview`. Each preset sets only the icon. Configure URLs, handlers, authorization, confirmation and labels in the application. A later `icon()` or `iconPosition()` wins. Use `icon(null)` to remove an icon.

#### Native icon aliases and modal fallbacks

Register package aliases in your application service provider’s `boot()` method. The [23 aliases](src/Enums/ActionIconAlias.php) cover the nine standard actions, four form buttons, two modal buttons and eight appearance presets. `Create` selects the standard action and `FormCreate` selects the resource form button.

```php
use Athphane\FilamentSupport\Enums\ActionIconAlias;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;

FilamentIcon::register([
    ActionIconAlias::Save->value => Heroicon::ArrowDownOnSquareStack,
    ActionIconAlias::Download->value => 'heroicon-o-cloud-arrow-down',
]);
```

For a default confirmation icon on actions without a trigger icon, set the following in `config/filament-support.php`.

```php
'actions' => [
    'enabled' => true,
    'modals' => ['submit_fallback' => Heroicon::OutlinedCheck],
],
```

- An explicit `icon()` wins. With inheritance enabled, `icon(null)` suppresses the submit icon too. A closure returning null permits fallbacks.
- Application `Action::configureUsing()` icon defaults take precedence on the six standard single actions. Filament sets bulk icons during concrete setup. Use a concrete bulk action’s `configureUsing()` after package boot or a global `isImportant: true` callback to override those.
- Dropdowns use grouped icons. Button groups use ordinary buttons, including the table icon when attached to a table. The package alias takes precedence over a configured preset icon when no contextual icon applies. A null class or form mapping opts out of that preset.
- Submit inherits the visible trigger icon first, then uses `ModalSubmit`, then `submit_fallback` (default null). With inheritance off it starts at the alias. `ModalCancel` overrides the configured cancel icon unless cancel is disabled. Explicit footer callbacks still replace these defaults.
- The scoped resolver reuses settings and callbacks. It reads the live registry when resolving icons, and evaluates record-dependent callbacks on the current action. Appearance presets select the alias when `appearance()` is called.

Use `app(\Athphane\FilamentSupport\Support\ActionIconResolver::class)->resolveIcon($action)` to read the icon after attaching the action to its table or group. See the [benchmark](tests/Benchmarks/README.md#v181-action-icons) for measured tradeoffs.

### Resource actions

```php
use Athphane\FilamentSupport\Actions\CreateResourceAction;
use Athphane\FilamentSupport\Actions\EditResourceAction;

$table
    ->headerActions([
        CreateResourceAction::make(InvoiceResource::class)
            ->parameters(['client_id' => $this->getOwnerRecord()->getKey()]),
    ])
    ->recordActions([
        EditResourceAction::make(InvoiceResource::class),
    ]);
```

These actions open the full resource page in a new tab. Use `openUrlInNewTab(false)` for same-tab navigation. Use `make('new-invoice')->resource(InvoiceResource::class)` to give an action a distinct name. The target resource controls access and must expose the requested page. Validate prefilled query parameters in the destination application.

### Authorized record and notification links

```php
use Athphane\FilamentSupport\Actions\NotificationRecordAction;
use Athphane\FilamentSupport\Support\ResourceUrlResolver;
use Filament\Notifications\Notification;

$url = ResourceUrlResolver::for($invoice)->view()->fallbackToEdit()->resolve();

Notification::make()->title('Invoice ready')->actions([
    NotificationRecordAction::make('invoice')->forRecord($invoice)->markAsRead(),
])->send();
```

The resolver checks resource access, the requested page and its record policy. It returns `null` when unavailable. Use `resource(InvoiceResource::class)` to choose a resource or `parameters(['parentRecord' => $project])` for nested routes. Models using `FilamentAdminUrls` can call `getAuthorizedAdminUrl('view')`. The existing `getAdminUrl()` keeps its original edit fallback.

Notification buttons default to view, open a new tab and close the notification. Pass a configured resolver to `forRecord()` for fallback behavior or supply an authorized HTTP(S) or root-relative URL with `url()`. Missing links disappear. Authorization runs for the active user and panel during serialization. For queues or other recipients, authorize the recipient explicitly and enforce access again at the destination.

### External links and activity details

```php
use Athphane\FilamentSupport\Infolists\Components\ActivityRelationSection;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;

TextColumn::make('website')->externalLink();
TextEntry::make('company')->externalLink(fn ($record) => $record->website);

ActivityRelationSection::make('causer')
    ->label('Performed by')
    ->recordLabelUsing(fn ($user) => $user->name)
    ->logsUrlUsing(fn ($user, $activity) => $user->authorizedLogsUrl());
```

The table and infolist modifiers add `externalLink()` unless an existing macro owns the name. Bare domains use HTTPS. Valid HTTP(S) links open in a new tab with a trailing icon. Invalid values stay plain. Keep URL callbacks inexpensive since Filament can evaluate them for both the link and its icon.

Use `causer`, `subject` or another relation with matching `_type` and `_id` attributes. The section preserves those attributes after deletion and links the name only when the view page is authorized. Eager load related models for lists. The optional logs callback should check access in the app and return a URL or null. No activity log package is required.

### Website and preview links

```php
use Athphane\FilamentSupport\Actions\ViewOnWebsiteAction;
use Illuminate\Support\Facades\URL;

ViewOnWebsiteAction::make()
    ->url(fn ($record) => route('posts.show', $record->slug))
    ->previewUrl(
        fn ($record) => URL::temporarySignedRoute('posts.show', now()->addHour(), ['post' => $record->slug]),
        when: fn ($record) => ! $record->isPublished(),
    );
```

Omit `previewUrl()` for a public link only. Missing or invalid destinations disable the action. The selected URL callback runs on demand and the label switches between “View on Website” and “Preview on Website”. Use HTTP(S) URLs or root-relative paths. Keep publication checks, preview authorization and signature verification in your application.

### Components

#### Relationship filters

```php
use Athphane\FilamentSupport\Tables\Filters\RelationshipSelectFilter;

RelationshipSelectFilter::make('company')
    ->relationship('company', 'name', fn ($query) => $query->where('active', true))
    ->multiple();
```

The filter enables search and preloading. Use `preload(false)` for large option lists. Filament handles relationship constraints and selection.

#### Relationship selects and money inputs

```php
use Athphane\FilamentSupport\Forms\Components\MoneyInput;
use Athphane\FilamentSupport\Forms\Components\RelationshipSelect;

RelationshipSelect::make('company_id')
    ->relationship('company', 'name')
    ->required();

MoneyInput::make('price')->currency('MVR')->required();
MoneyInput::make('balance')->currency('USD')->preserveDecimals();
MoneyInput::make('adjustments')->currency(fn () => 'USD')->scale(3)->allowNegative();
```

`RelationshipSelect` turns on search and preloading. Keep native relationship query constraints, validation and `multiple()` where applicable. For large lists use `preload(false)` to fetch search results on demand.

`MoneyInput` accepts nonnegative amounts with at most two fractional digits by default. The currency prefix is display-only. Use `scale(0)` for whole numbers or `scale(null)` for unrestricted numeric precision. Review existing negative values and decimal precision before migrating. This field uses Filament’s native numeric casting and does not convert to minor units, exchange currencies or round stored values.

Use `preserveDecimals()` to keep large amounts and trailing zeros as strings. Supply a decimal string (for example, from an Eloquent `decimal:2` cast) or an integer. This mode uses a text field with a decimal keyboard hint and rejects floats and scientific notation. Precision already lost to floating-point conversion cannot be recovered.

#### Slugs and timestamps

```php
use Athphane\FilamentSupport\Forms\Components\SlugInput;
use Athphane\FilamentSupport\Infolists\Components\Timestamps;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;

TextInput::make('title')->hasSlugField();
SlugInput::make()->required()->uniqueRecord();

Timestamps::make()->since()->hiddenOnCreate()->columns(2);
```

With form modifiers enabled, the title populates `slug` on blur during creation. The input works independently and `uniqueRecord()` uses Filament’s unique rule, ignoring the current record on edit. For scoped uniqueness use `modifyRuleUsing` and enforce the same constraint in the database.

`Timestamps` displays read-only `created_at` and `updated_at` entries in forms or infolists. It defaults to absolute dates. Customize with `dateTime('Y-m-d')`, `attributes('created_on', 'changed_on')` or `labels('Added', 'Changed')`.


Use a common placeholder for missing dates or supply `->placeholder(fn (TextEntry $component) => $component->getLabel())`. Each entry evaluates the callback in its own context. Calling `getPlaceholder()` on the group uses the creation entry’s defaults even with `updatedFirst()`. Entry callbacks customize each native `TextEntry` after group defaults are applied, independently of display order.

```php
Timestamps::make()
    ->since()
    ->placeholder('-')
    ->updatedFirst()
    ->createdUsing(fn (TextEntry $entry) => $entry->label('Added'))
    ->updatedUsing(fn (TextEntry $entry) => $entry->label('Last modified'));
```

#### Coordinate (Form Component)

A Google Maps coordinate picker for Filament forms. Both the field and the infolist map accept arrays keyed by `lat` and `lng` or `latitude` and `longitude`. The normalized state uses `lat` and `lng`.

```php
use Athphane\FilamentSupport\Forms\Components\Coordinate;

Coordinate::make('coordinates')
    ->defaultCoordinates(4.1749, 73.5079)
    ->mapHeight(500);
```

#### Publishing controls

The select keeps its policy-based default. Inline toggle buttons default to draft. Use `statuses()` to set the draft and published cases of your application’s backed enum. All its cases appear as options. Use `defaultUsingPublishPolicy()` to check the current user’s publish ability or `default()` to set an explicit value. Enforce authorization separately when saving.

```php
use Athphane\FilamentSupport\Forms\Components\PublishStatusSelect;
use Athphane\FilamentSupport\Forms\Components\PublishStatusToggleButtons;

PublishStatusSelect::make('status');

PublishStatusToggleButtons::make('status')
    ->statuses(ArticleStatus::Writing, ArticleStatus::Live)
    ->defaultUsingPublishPolicy();
```

#### Media Library uploads

Version 1.4 adds five opt-in fields. Existing `SpatieMediaLibraryFileUpload` fields and subclasses keep their 1.3 behavior, even when you configure `uploads`. You can adopt the new fields one at a time without republishing the configuration.

Use these fields with a model that implements Spatie’s `HasMedia` contract. The field name identifies the media collection unless you supply a collection name or closure.

```php
use Athphane\FilamentSupport\Forms\Components\AdditionalDocuments;
use Athphane\FilamentSupport\Forms\Components\DocumentUpload;
use Athphane\FilamentSupport\Forms\Components\GalleryUpload;
use Athphane\FilamentSupport\Forms\Components\AvatarUpload;
use Athphane\FilamentSupport\Forms\Components\ImageUpload;
use Athphane\FilamentSupport\Forms\Components\MediaUpload;

MediaUpload::make('attachment')->collection('files');
AvatarUpload::make('avatar')->collection('avatars');
ImageUpload::make('cover')->maxSize(2048);
GalleryUpload::make('photos')->maxFiles(6);
DocumentUpload::make('proof')->disk('vault')->downloadable(false);
AdditionalDocuments::make();
AdditionalDocuments::make('supporting_files')->collection(fn (): string => 'evidence');
```

| Field | Accepted files by default | Limits and layout |
| --- | --- | --- |
| `MediaUpload` | No additional MIME restriction | Single, 10 MiB |
| `AvatarUpload` | Same allowlist as `ImageUpload` | Private, full-width avatar, 5 MiB. Override with `visibility()` or `maxSize()` |
| `ImageUpload` | JPEG, PNG, WebP | Single, 5 MiB |
| `GalleryUpload` | Same as images | Reorderable grid, up to 10 images, 5 MiB each |
| `DocumentUpload` | PDF, JPEG, PNG | Single, 10 MiB |
| `AdditionalDocuments` | Same as documents | Reorderable grid, 10 MiB each, no package count limit |

`AdditionalDocuments::make()` uses `additional_documents` for both the field and collection. Pass a name to change both. Keep model limits, conversions and application-specific validation in the application.

##### Project defaults

Field methods override project settings, which override the package defaults. Add any of these keys alongside `modifiers` in `config/filament-support.php`. File sizes use KiB. PHP, Livewire and Media Library limits still apply.

```php
'uploads' => [
    'disk' => null, // Use media-library.disk_name, including private disks.
    'max_size' => 10240,
    'preserve_filenames' => false,
    'downloadable' => true,
    'openable' => true,
    'previewable' => true,
    'images' => [
        'max_size' => 5120,
        'mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
    ],
    'gallery' => [
        'max_files' => 10,
        'reorderable' => true,
    ],
    'documents' => [
        'max_size' => null, // Inherit uploads.max_size.
        'mime_types' => ['application/pdf', 'image/jpeg', 'image/png'],
        'pdf_preview' => false,
    ],
],
```

Visibility follows the selected disk’s `visibility` setting and defaults to private when absent. Use `->visibility('private')` or `->visibility('public')` to override it. Set `->disk()` explicitly for collections that use a different disk from the project default.

Reuse the same MIME lists inside your model’s `registerMediaCollections()` method. A field’s `acceptedFileTypes()` override applies only to that field.

```php
use Athphane\FilamentSupport\Support\Media\AllowedMimeTypes;

public function registerMediaCollections(): void
{
    $this->addMediaCollection('photos')->acceptsMimeTypes(AllowedMimeTypes::images());
    $this->addMediaCollection('additional_documents')->acceptsMimeTypes(AllowedMimeTypes::documents());
}
```

##### Optional PDF previews

Install the viewer in the application and publish its assets.

```bash
composer require asmit/filament-upload:^2.0
php artisan filament:assets
```

```php
DocumentUpload::make('proof')->enablePdfPreview(height: 400, toolbar: false, zoomLevel: 100);
AdditionalDocuments::make()->disablePdfPreview();
```

Set `uploads.documents.pdf_preview` to `true` to enable the viewer for both document fields by default. Use `disablePdfPreview()` to keep Filament’s native renderer on an individual field. The package only wraps enabled fields. The viewer respects `previewable(false)`. Asmit registers its plugin and options with FilePond globally, so fields on the same page may share viewer settings.

##### Switching a field to MediaUpload

- Replace the package’s `SpatieMediaLibraryFileUpload` import and field class with `MediaUpload` or a specialized field. The original component always uses the field name for its collection. The new fields honor explicit `collection()` values. Existing media stays in its original collection and disk. Keep the old name and disk explicitly where needed.
- Filament generates storage names at every filename length. The old 26-character cutoff is gone. Use `preserveFilenames()` for original names or `getUploadedFileNameForStorageUsing()` for a custom naming callback. Only preserve untrusted filenames on storage where they cannot be executed.
- Check the new size limits and open, download and preview defaults. Merge the desired `uploads` keys into published config and refresh cached configuration.
- Replace equivalent application wrappers and PDF macros with the package fields after checking local rules. Applications that previously preserved additional document names must opt in. Keep business rules and conversions in the app.

#### CoordinateMap (Infolist Component)

Read-only coordinate map display.

```php
use Athphane\FilamentSupport\Infolists\Components\CoordinateMap;

CoordinateMap::make('coordinates');
```

### Enums

#### PublishStatuses

Enum for content publishing status with Filament integration.

```php
use Athphane\FilamentSupport\Enums\PublishStatuses;

// Options: DRAFT, PENDING, PUBLISHED, REJECTED
// Includes color, icon, and label methods for Filament
```

### Traits

#### FilamentAdminUrls

Generate admin URLs for model records.

```php
use Athphane\FilamentSupport\Traits\FilamentAdminUrls;

class Post extends Model
{
    use FilamentAdminUrls;

    // Disable admin URL generation if needed
    public function disableAdminUrlGeneration(): bool
    {
        return true;
    }
}

// Usage
$adminUrl = $post->getAdminUrl('edit');
```

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Athfan Khaleel](https://github.com/athphane)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
