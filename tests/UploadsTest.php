<?php

use Asmit\FilamentUpload\FilamentUploadServiceProvider;
use Athphane\FilamentSupport\Forms\Components\AdditionalDocuments;
use Athphane\FilamentSupport\Forms\Components\AvatarUpload;
use Athphane\FilamentSupport\Forms\Components\DocumentUpload;
use Athphane\FilamentSupport\Forms\Components\GalleryUpload;
use Athphane\FilamentSupport\Forms\Components\ImageUpload;
use Athphane\FilamentSupport\Forms\Components\MediaUpload;
use Athphane\FilamentSupport\Forms\Components\SpatieMediaLibraryFileUpload;
use Athphane\FilamentSupport\Support\Media\AllowedMimeTypes;
use Filament\Forms\FormsServiceProvider;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\SupportServiceProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\LivewireServiceProvider;

function makeTemporaryPdfUpload(string $name): TemporaryUploadedFile
{
    $disk = Storage::fake('uploads');
    $path = TemporaryUploadedFile::generateHashNameWithOriginalNameEmbedded(UploadedFile::fake()->create($name));
    $disk->put('livewire-tmp/'.$path, '%PDF-1.4');

    return new TemporaryUploadedFile($path, 'uploads');
}

it('keeps the v1.3 upload field independent of the new upload configuration', function (): void {
    config([
        'media-library.disk_name' => 'cdn',
        'filesystems.disks.cdn.visibility' => 'public',
        'filament-support.uploads.disk' => 'vault',
        'filament-support.uploads.max_size' => 100,
        'filament-support.uploads.documents.pdf_preview' => true,
    ]);

    $field = SpatieMediaLibraryFileUpload::make('proof')->collection('other');
    expect($field->getCollection())->toBe('proof')
        ->and($field->getDiskName())->toBe('cdn')
        ->and($field->getVisibility())->toBe('public')
        ->and($field->getMaxSize())->toBeNull()
        ->and($field->isDownloadable())->toBeFalse()
        ->and($field->isOpenable())->toBeFalse()
        ->and($field->hasView())->toBeFalse();
});

it('keeps the v1.3 filename cutoff at 26 characters including the extension', function (): void {
    $field = SpatieMediaLibraryFileUpload::make('proof');
    $shortName = str_repeat('a', 21).'.pdf';
    $longName = str_repeat('a', 22).'.pdf';

    $short = $field->getUploadedFileNameForStorage(makeTemporaryPdfUpload($shortName));
    $long = $field->getUploadedFileNameForStorage(makeTemporaryPdfUpload($longName));

    expect($short)->toBe($shortName)
        ->and($long)->toEndWith('.pdf')
        ->and(Str::isUlid(pathinfo($long, PATHINFO_FILENAME)))->toBeTrue();
});

it('keeps the private media disk and resolves visibility from the selected disk', function (): void {
    config([
        'media-library.disk_name' => 'vault',
        'filesystems.disks.vault.visibility' => 'private',
        'filesystems.disks.cdn.visibility' => 'public',
    ]);

    $field = MediaUpload::make('attachment');
    expect($field->getDiskName())->toBe('vault')
        ->and($field->getVisibility())->toBe('private');

    config(['filament-support.uploads.disk' => 'cdn']);
    $field = DocumentUpload::make('attachment');
    expect($field->getDiskName())->toBe('cdn')
        ->and($field->getVisibility())->toBe('public')
        ->and($field->disk(fn (): string => 'unknown')->getVisibility())->toBe('private')
        ->and($field->visibility('public')->getVisibility())->toBe('public');
});

it('falls back to the field name only when the collection resolves to null', function (): void {
    $field = AdditionalDocuments::make('proofs');
    expect($field->getCollection())->toBe('proofs')
        ->and($field->collection('receipts')->getCollection())->toBe('receipts')
        ->and($field->collection(fn (): string => 'archive')->getCollection())->toBe('archive')
        ->and($field->collection(fn (): ?string => null)->getCollection())->toBe('proofs');
});

it('uses native filename generation, preservation and callbacks regardless of length', function (string $name): void {
    $file = makeTemporaryPdfUpload($name);
    $field = DocumentUpload::make('proof');
    expect($field->getUploadedFileNameForStorage($file))->toBe($file->hashName())
        ->and($field->preserveFilenames()->getUploadedFileNameForStorage($file))->toBe($name)
        ->and($field->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => 'custom-'.$file->getClientOriginalName())
            ->getUploadedFileNameForStorage($file))->toBe('custom-'.$name);
})->with(['a.pdf', 'a-very-long-original-document-name.pdf']);

it('sets the general upload defaults', function (): void {
    $field = MediaUpload::make('attachment');
    expect($field->getMaxSize())->toBe(10240)
        ->and($field->shouldPreserveFilenames())->toBeFalse()
        ->and($field->isDownloadable())->toBeTrue()
        ->and($field->isOpenable())->toBeTrue()
        ->and($field->isPreviewable())->toBeTrue()
        ->and($field->hasView())->toBeFalse();
});

it('shares image and document validation with the corresponding grids', function (): void {
    $image = ImageUpload::make('cover');
    $gallery = GalleryUpload::make('photos');
    $document = DocumentUpload::make('proof');
    $documents = AdditionalDocuments::make();

    expect(AllowedMimeTypes::images())->toBe(['image/jpeg', 'image/png', 'image/webp'])
        ->and(AllowedMimeTypes::documents())->toBe(['application/pdf', 'image/jpeg', 'image/png'])
        ->and($image->getAcceptedFileTypes())->toBe(AllowedMimeTypes::images())
        ->and($image->isMultiple())->toBeFalse()
        ->and($gallery->getAcceptedFileTypes())->toBe(AllowedMimeTypes::images())
        ->and($gallery->getMaxSize())->toBe(5120)
        ->and($gallery->getMaxFiles())->toBe(10)
        ->and($document->getAcceptedFileTypes())->toBe(AllowedMimeTypes::documents())
        ->and($document->isMultiple())->toBeFalse()
        ->and($documents->getCollection())->toBe('additional_documents')
        ->and($documents->getAcceptedFileTypes())->toBe(AllowedMimeTypes::documents())
        ->and($documents->getMaxSize())->toBe(10240)
        ->and($documents->getMaxFiles())->toBeNull()
        ->and($documents->shouldPreserveFilenames())->toBeFalse();

    foreach ([$gallery, $documents] as $grid) {
        expect($grid->isMultiple())->toBeTrue()
            ->and($grid->isReorderable())->toBeTrue()
            ->and($grid->getPanelLayout())->toBe('grid');
    }
});

it('allows partial project config and gives field settings priority', function (): void {
    config(['filament-support.uploads' => [
        'max_size' => 3000,
        'preserve_filenames' => true,
        'downloadable' => false,
        'openable' => false,
        'previewable' => false,
        'images' => ['max_size' => 900, 'mime_types' => ['image/png']],
        'gallery' => ['max_files' => 3, 'reorderable' => false],
        'documents' => ['mime_types' => ['application/pdf']],
    ]]);

    $field = AdditionalDocuments::make();
    expect($field->getMaxSize())->toBe(3000)
        ->and($field->getAcceptedFileTypes())->toBe(['application/pdf'])
        ->and($field->shouldPreserveFilenames())->toBeTrue()
        ->and($field->isDownloadable())->toBeFalse()
        ->and($field->isOpenable())->toBeFalse()
        ->and($field->isPreviewable())->toBeFalse();

    config(['filament-support.uploads.documents.max_size' => 2000]);
    $document = DocumentUpload::make('proof');
    expect($document->getMaxSize())->toBe(2000)
        ->and($document->maxSize(100)->getMaxSize())->toBe(100)
        ->and($document->preserveFilenames(false)->shouldPreserveFilenames())->toBeFalse()
        ->and($document->downloadable()->isDownloadable())->toBeTrue()
        ->and($document->openable()->isOpenable())->toBeTrue()
        ->and($document->previewable()->isPreviewable())->toBeTrue();

    $gallery = GalleryUpload::make('photos');
    expect($gallery->getAcceptedFileTypes())->toBe(['image/png'])
        ->and($gallery->getMaxSize())->toBe(900)
        ->and($gallery->isReorderable())->toBeFalse()
        ->and($gallery->getMaxFiles())->toBe(3)
        ->and($gallery->maxFiles(5)->getMaxFiles())->toBe(5)
        ->and($gallery->reorderable()->isReorderable())->toBeTrue()
        ->and($gallery->acceptedFileTypes(['image/jpeg'])->getAcceptedFileTypes())->toBe(['image/jpeg'])
        ->and(AllowedMimeTypes::images())->toBe(['image/png']);
});

it('allows opting out of project PDF previews before resolving the dependency', function (): void {
    expect(DocumentUpload::make('proof')->hasView())->toBeFalse();
    config(['filament-support.uploads.documents.pdf_preview' => true]);
    expect(AdditionalDocuments::make()->disablePdfPreview()->hasView())->toBeFalse()
        ->and(ImageUpload::make('cover')->hasView())->toBeFalse()
        ->and(MediaUpload::make('file')->hasView())->toBeFalse();
});

it('explains how to install the optional viewer', function (): void {
    expect(fn () => DocumentUpload::make('proof')->enablePdfPreview())
        ->toThrow(LogicException::class, 'composer require asmit/filament-upload:^2.0');
})->skip(class_exists(FilamentUploadServiceProvider::class), 'Asmit is installed.');

it('renders the optional viewer around the native upload', function (): void {
    app()->register(LivewireServiceProvider::class);
    app()->register(SupportServiceProvider::class);
    app()->register(FormsServiceProvider::class);
    if (class_exists(FilamentUploadServiceProvider::class)) {
        app()->register(FilamentUploadServiceProvider::class);
    }
    config(['filament-support.uploads.documents.pdf_preview' => true]);
    $livewire = new class extends Component implements HasSchemas
    {
        use InteractsWithSchemas;

        public array $data = [];
    };
    $schema = Schema::make($livewire)->statePath('data')->components([
        DocumentUpload::make('proof'),
        AdditionalDocuments::make()->enablePdfPreview(height: 600, toolbar: true, zoomLevel: 125),
    ]);

    [$default, $custom] = $schema->getComponents();
    expect($default->toHtml())->toContain('advancedFileUpload(', 'pdfPreviewHeight: 400', 'const height = 400;', 'pdfToolbar: false', 'pdfZoom: 100', 'filepond-pdf', 'data.proof')
        ->and($custom->toHtml())->toContain('pdfPreviewHeight: 600', 'const height = 600;', 'pdfToolbar: true', 'pdfZoom: 125', 'data.additional_documents');
})->skip(! class_exists(FilamentUploadServiceProvider::class), 'Install asmit/filament-upload to test rendering.');

it('keeps avatars private and restores the configured image allowlist after avatar setup', function (): void {
    config(['filament-support.uploads.images.mime_types' => ['image/png'],
        'filament-support.uploads.images.max_size' => 2048,
        'filesystems.disks.public.visibility' => 'public']);
    $avatar = AvatarUpload::make('photo')->disk('public');
    expect($avatar->isAvatar())->toBeTrue()
        ->and($avatar->getVisibility())->toBe('private')
        ->and($avatar->getCollection())->toBe('photo')
        ->and($avatar->getAcceptedFileTypes())->toBe(['image/png'])
        ->and($avatar->getMaxSize())->toBe(2048);

    $avatar->visibility('public')->collection('avatars')->maxSize(500);
    expect($avatar->getVisibility())->toBe('public')
        ->and($avatar->getCollection())->toBe('avatars')
        ->and($avatar->getMaxSize())->toBe(500);
});
