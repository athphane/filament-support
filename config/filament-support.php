<?php

use Athphane\FilamentSupport\Support\ActionDefaults;
use Athphane\FilamentSupport\Support\SavedViews\SavedView;
use Filament\Support\Enums\IconPosition;

return [
    'modifiers' => [
        'forms' => env('FILAMENT_SUPPORT_MODIFIER_FORMS', true),
        'actions' => env('FILAMENT_SUPPORT_MODIFIER_ACTIONS', true),
        'tables' => env('FILAMENT_SUPPORT_MODIFIER_TABLES', true),
        'infolists' => env('FILAMENT_SUPPORT_MODIFIER_INFOLISTS', true),
        'summarizers' => env('FILAMENT_SUPPORT_MODIFIER_SUMMARIZERS', true),
    ],

    'actions' => [
        'enabled' => false,
        'icon_position' => IconPosition::After,
        'icons' => ActionDefaults::ICONS,
        'forms' => ActionDefaults::FORMS,
        'modals' => ActionDefaults::MODALS,
    ],

    'saved_views' => [
        'model' => SavedView::class,
        'legacy_panel' => null,
    ],

    'uploads' => [
        // Sizes are in KiB. A null disk follows media-library.disk_name.
        'disk' => null,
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
            'pdf_preview' => false,
            'mime_types' => ['application/pdf', 'image/jpeg', 'image/png'],
        ],
    ],
];
