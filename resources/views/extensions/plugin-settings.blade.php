@php
    $sections = collect($form->tabs)->filter(fn ($tab) => $tab->getCustomFields() !== [])->values();
    $tabs = $formLayout === 'tabs' && $sections->count() > 1;
@endphp
<div data-plugin-fields @if($tabs) data-plugin-tabs @endif>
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
            <section id="plugin-section-{{ $section->id }}" @if($tabs) data-plugin-tabpanel role="tabpanel" aria-labelledby="plugin-tab-{{ $section->id }}" @endif>
                <fieldset class="crud-form-fields crud-plugin-section">
                    <legend>{{ trans($section->label) }}</legend>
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
                </fieldset>
            </section>
        @endforeach
    @elseif($formLayout === null)
        <fieldset class="crud-form-fields">
            @include('extensions.plugin-fields', ['fields' => $form->getAllCustomFields(true)])
        </fieldset>
    @endif
</div>
