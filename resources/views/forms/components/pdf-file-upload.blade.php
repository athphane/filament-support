@php
    use Filament\Support\Facades\FilamentAsset;
    use Filament\Support\Facades\FilamentView;
@endphp

<div
    x-data="advancedFileUpload({
        pdfPreviewHeight: @js($pdfPreviewHeight ?? 400),
        pdfScrollbar: 0,
        pdfDisplayPage: 1,
        pdfToolbar: @js($pdfToolbar ?? false),
        pdfNavPanes: false,
        pdfZoom: @js($pdfZoomLevel ?? 100),
        pdfView: '',
        allowPdfPreview: @js($isPreviewable()),
    })"
    @if (FilamentView::hasSpaMode())
        x-load="visible || event (ax-modal-opened)"
    @else
        x-load
    @endif
    x-load-src="{{ FilamentAsset::getAlpineComponentSrc('filepond-pdf', 'asmit/filament-upload') }}"
    x-load-css="[@js(FilamentAsset::getStyleHref(id: 'filepond-pdf', package: 'asmit/filament-upload'))]"
>
    {{-- FilePond lays out a grid using one row height. Size the pond itself so
         its scroll area and drop targets follow the preview across breakpoints. --}}
    <div class="fs-pdf-upload" x-data="{
        init() {
            const height = @js($pdfPreviewHeight ?? 400);
            let pond, originalRatio, item

            const resize = new ResizeObserver(([entry]) => {
                if (entry.target !== item || !item.offsetWidth) return

                const ratio = String(height / item.offsetWidth)
                if (pond.styleItemPanelAspectRatio !== ratio) {
                    pond.styleItemPanelAspectRatio = ratio
                }
            })

            const sync = () => {
                const preview = this.$el.querySelector('.filepond--pdf-preview-iframe')
                const next = preview?.closest('.filepond--item')
                if (next === item) return

                resize.disconnect()
                item = next
                if (!item) {
                    if (pond) pond.styleItemPanelAspectRatio = originalRatio
                    pond = null
                    return
                }

                if (!pond) {
                    pond = window.FilePond.find(item.closest('.filepond--root'))
                    originalRatio = pond.styleItemPanelAspectRatio
                }
                resize.observe(item)
            }

            const mutations = new MutationObserver(sync)
            mutations.observe(this.$el, { childList: true, subtree: true })
            this.cleanup = () => {
                mutations.disconnect()
                resize.disconnect()
            }
            sync()
        },
        cleanup: null,
        destroy() { this.cleanup?.() },
    }">
        <style>
            .fs-pdf-upload .filepond--pdf-preview-iframe {
                height: 100%;
                transform: none;
            }
        </style>
        {!! $toEmbeddedHtml() !!}
    </div>
</div>
