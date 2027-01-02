# Saved table views

Use the trait on a Filament `ListRecords` page. Each signed-in user can save, replace, apply and delete named views for that resource. Saving a name again replaces the previous state.

## New installation

The package registers a publishable migration. Run these commands only if you want the default `filament_saved_views` table.

```sh
php artisan vendor:publish --tag=filament-support-migrations
php artisan migrate
```

Add the group alongside your existing page header actions.

```php
use Athphane\FilamentSupport\Tables\Concerns\HasSavedTableViews;
use Filament\Resources\Pages\ListRecords;

class ListInvoices extends ListRecords
{
    use HasSavedTableViews;

    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->savedViewsAction()];
    }
}
```

The group uses action names `saveView`, `applyView` and `deleteView`. It stores applied filters, global and individual column searches, sort, page size and active tab. Applying a view clears bulk selection and `filter_ids`, returns to the first page and uses Filament’s update hooks to sync deferred filters and session preferences.

The default scope includes the current panel, guard, user, tenant and resource class. The page checks resource access on each operation. A tenant panel requires a current tenant. Renaming a resource, panel or guard changes the scope. Keep authorization in resource queries and validate app-specific filter values there. The trait checks filter visibility and state shape, column visibility and capabilities, sort direction, tab keys and page sizes. It cannot infer permissions for individual filter options.

The default table uses string user IDs to accommodate multiple auth providers. Clean up saved rows when deleting users, or customize the published migration to use a cascading foreign key for a single user table. Search terms and filter values may be sensitive.

## Existing skeleton installations

Keep the existing `saved_views` table and skip the package migration. Replace the skeleton's local trait with `HasSavedTableViews` and keep the existing `savedViewsAction()` call. Configure the model in `config/filament-support.php`.

```php
'saved_views' => [
    'model' => App\Models\SavedView::class,
    'legacy_panel' => 'admin',
],
```

Set `legacy_panel` only for the original non-tenant panel with the same guard and user IDs. This panel continues to use the raw resource class as its key so existing rows remain readable. Legacy rows contain no guard identifier. Leave this setting null for new installations. Other panels and tenants always use the scoped key.

A custom Eloquent model must support the `id` primary key, fillable `user_id`, `resource`, `name` (80 characters), and `state` with an array cast. Keep a unique constraint on `user_id`, `resource` and `name`. The package applies its own ownership scope and does not require a model scope.
