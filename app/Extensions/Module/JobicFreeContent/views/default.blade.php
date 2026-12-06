@php
    $name = $field->getName();
    $fieldId = 'plugin-'.$name;
    $value = $field->savedValue();
@endphp
<x-form.field variant="crud" :label="trans($field->getLabel())" :for="$fieldId">
    @if($name !== 'image_id')
        <textarea id="{{ $fieldId }}" class="input" name="{{ $name }}" rows="5">{{ $value }}</textarea>
    @else
        @php
            $image = \App\Extensions\Module\JobicFreeContent\JobicFreeContent::image($value);
            $canBrowse = collect(['admin.content', 'admin.content.taxonomy.manage.any', 'admin.content.posts.manage', 'admin.content.pages.manage', 'admin.settings.seo'])
                ->contains(fn ($permission) => app(\App\Support\AdminAccess::class)->allows(auth()->user(), $permission));
        @endphp
        <div data-free-picker data-url="{{ route('admin.media-manager.browse') }}" data-error="{{ __('jobic-free::module.picker_error') }}">
            <input type="hidden" id="{{ $fieldId }}" name="{{ $name }}" value="{{ $value }}">
            <p data-free-selected aria-live="polite">{{ $image?->name }}</p>
            @if($canBrowse)
                <button type="button" class="vuero-button" data-free-open>{{ __('jobic-free::module.image_id') }}</button>
                <button type="button" class="vuero-button" data-free-remove @if(!$image) hidden @endif>{{ __('taxonomies.media_remove') }}</button>
                <dialog class="crud-dialog" data-free-dialog aria-labelledby="free-media-title">
                    <header>
                        <h2 id="free-media-title">{{ __('taxonomies.media_manager_title') }}</h2>
                        <button type="button" class="vuero-button" data-free-close>{{ __('taxonomies.cancel') }}</button>
                    </header>
                    <div class="crud-dialog-body">
                        <label for="free-media-search">{{ __('jobic-free::module.picker_search') }}</label>
                        <input id="free-media-search" class="input" type="search" data-free-search>
                        <nav data-free-folders aria-label="{{ __('taxonomies.media_manager_title') }}"></nav>
                        <p data-free-status role="status"></p>
                        <div data-free-results></div>
                        <button type="button" class="vuero-button" data-free-previous>{{ __('extensions.previous') }}</button>
                        <button type="button" class="vuero-button" data-free-next>{{ __('extensions.next') }}</button>
                    </div>
                </dialog>
                @once
                    @push('scripts')
                        <script>{!! $field->pickerScript() !!}</script>
                    @endpush
                @endonce
            @endif
        </div>
    @endif
</x-form.field>
