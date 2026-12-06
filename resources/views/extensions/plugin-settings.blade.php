@php
    $sections = collect($form->tabs)->filter(fn ($tab) => $tab->getCustomFields() !== [])->values();
    $tabs = $formLayout === 'tabs' && $sections->count() > 1;
@endphp
@if($tabs)
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/plugin-settings-tabs.css') }}">
    @endpush
@endif
<fieldset class="crud-form-fields crud-plugin-section" data-plugin-fields @if($tabs) data-plugin-tabs @endif>
    <legend data-plugin-settings-title>{{ __('admin.settings') }}</legend>
    @if($tabs)
        <div class="crud-plugin-tabs" data-plugin-tablist role="tablist" aria-label="{{ __('extensions.plugin_settings') }}" hidden>
            @foreach($sections as $section)
                <button type="button" role="tab" id="plugin-tab-{{ $section->id }}" aria-controls="plugin-section-{{ $section->id }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}">
                    {{ trans($section->label) }}
                </button>
            @endforeach
        </div>
    @endif
    @if($formLayout !== null && $sections->isNotEmpty())
        @foreach($sections as $section)
            @if($sections->count() > 1)
                <section @class(['crud-plugin-field-group', 'crud-plugin-tabpanel' => $tabs]) id="plugin-section-{{ $section->id }}" @if($tabs) data-plugin-tabpanel role="tabpanel" aria-labelledby="plugin-tab-{{ $section->id }}" @endif>
                    @unless($tabs)<h2 class="crud-plugin-field-group">{{ trans($section->label) }}</h2>@endunless
            @endif
            @foreach($section->fields as $field)
                @if($field instanceof \JobMetric\Form\Group\Group)
                    <fieldset class="crud-plugin-field-group">
                        <legend>{{ trans($field->label) }}</legend>
                        @include('extensions.plugin-fields', ['fields' => $field->customFields])
                    </fieldset>
                @else
                    @include('extensions.plugin-fields', ['fields' => [$field]])
                @endif
            @endforeach
            @if($sections->count() > 1)
                </section>
            @endif
        @endforeach
    @elseif($formLayout === null)
        @include('extensions.plugin-fields', ['fields' => $form->getAllCustomFields(true)])
    @endif
</fieldset>
