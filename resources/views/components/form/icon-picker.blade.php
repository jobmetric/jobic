@props(['name', 'id', 'value' => null, 'disabled' => false])

@php
    $selection = \App\CustomFields\IconPicker\IconPicker::selection($value);
    $selected = $selection['name'] ?? '';
    $color = $selection['color'] ?? null;
@endphp
<div class="cms-icon-picker" data-icon-picker data-icon-catalog="{{ asset('icons/picker-catalog.json') }}"
    data-icon-sprite="{{ asset('icons/picker-sprite.svg') }}">
    <input type="hidden" name="{{ $name }}" value="{{ $selected.($color ? ':'.$color : '') }}" data-icon-picker-value @disabled($disabled)>
    <button type="button" id="{{ $id }}" class="input cms-icon-picker__trigger" data-icon-picker-open
        aria-haspopup="dialog" aria-controls="{{ $id }}-picker" @disabled($disabled)>
        <span data-icon-picker-symbol><x-form.icon-glyph :name="$selected ?: 'search'" :color="$color" size="20" /></span>
        <span data-icon-picker-label dir="auto">{{ $selected ? preg_replace('/\A(?:lucide-|tabler-filled-)/', '', $selected) : __('icon_picker.choose') }}</span>
        <x-form.icon-glyph name="chevron-down" size="16" />
    </button>
    @unless($disabled)
        <dialog class="crud-dialog cms-icon-picker__dialog" id="{{ $id }}-picker" aria-labelledby="{{ $id }}-picker-title" data-icon-picker-dialog>
            <header>
                <h2 id="{{ $id }}-picker-title">{{ __('icon_picker.choose') }}</h2>
                <button class="crud-icon-button" type="button" data-icon-picker-close aria-label="{{ __('icon_picker.close') }}"><x-vuero.icon name="x" /></button>
            </header>
            <div class="crud-dialog-body">
                <label for="{{ $id }}-search">{{ __('icon_picker.search') }}</label>
                <x-form.input :id="$id.'-search'" type="search" :name="null" data-icon-picker-search autofocus />
                <div class="cms-icon-picker__groups" role="group" aria-label="{{ __('icon_picker.catalog') }}">
                    @foreach(__('icon_picker.groups') as $key => $group)
                        <button type="button" data-icon-picker-group="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $group }}</button>
                    @endforeach
                </div>
                <div class="cms-icon-picker__results" data-icon-picker-results aria-busy="false">
                    <p data-icon-picker-loading role="status" hidden>{{ __('icon_picker.loading') }}</p>
                    <p data-icon-picker-error role="alert" hidden>{{ __('icon_picker.failed') }}</p>
                    <p data-icon-picker-empty role="status" hidden>{{ __('icon_picker.empty') }}</p>
                    <div data-icon-picker-grid></div>
                    <button type="button" class="vuero-button" data-icon-picker-more hidden>{{ __('icon_picker.more') }}</button>
                </div>
                <div class="cms-icon-picker__color">
                    <span data-icon-picker-draft aria-hidden="true"></span>
                    <label for="{{ $id }}-color">{{ __('icon_picker.color') }}</label>
                    <input id="{{ $id }}-color" type="color" value="{{ $color ?? '#2563eb' }}" data-icon-picker-color>
                    <button type="button" class="vuero-button" data-icon-picker-reset-color>{{ __('icon_picker.theme_color') }}</button>
                </div>
            </div>
            <footer>
                <button type="button" class="vuero-button" data-icon-picker-remove>{{ __('icon_picker.none') }}</button>
                <button type="button" class="vuero-button is-primary" data-icon-picker-apply>{{ __('icon_picker.apply') }}</button>
            </footer>
        </dialog>
    @endunless
</div>
