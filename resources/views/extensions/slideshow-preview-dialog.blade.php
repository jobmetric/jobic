<dialog class="crud-dialog slideshow-preview-dialog" data-slideshow-preview
    data-preview-url="{{ route('admin.settings.extensions.plugins.preview', $extension->id) }}"
    aria-labelledby="slideshow-preview-title">
    <header>
        <h2 id="slideshow-preview-title">{{ __('site.carousel_preview') }}</h2>
        <button type="button" class="crud-icon-button" data-slideshow-preview-close aria-label="{{ __('extensions.dismiss') }}">
            <x-vuero.icon name="x" size="18" />
        </button>
    </header>
    <div class="crud-dialog-body">
        <div class="slideshow-preview-dialog__devices" role="group" aria-label="{{ __('site.carousel_preview') }}">
            <button type="button" data-preview-device="desktop" aria-pressed="false">
                {{ __('site.carousel_preview_desktop') }}
            </button>
            <button type="button" data-preview-device="mobile" aria-pressed="false">
                {{ __('site.carousel_preview_mobile') }}
            </button>
        </div>
        <p data-preview-error role="alert"></p>
        <div class="slideshow-preview-dialog__viewport" data-preview-viewport>
            <div class="slideshow-preview-dialog__frame-area" data-preview-frame-area>
                <div class="slideshow-preview-dialog__frame" data-preview-frame hidden>
                    <iframe title="{{ __('site.carousel_preview') }}" sandbox="allow-scripts" hidden></iframe>
                </div>
            </div>
            <div class="slideshow-preview-dialog__loading" data-preview-loading role="status" hidden>
                <span class="crud-spinner" aria-hidden="true"></span>
                {{ __('extensions.loading') }}
            </div>
        </div>
    </div>
</dialog>
