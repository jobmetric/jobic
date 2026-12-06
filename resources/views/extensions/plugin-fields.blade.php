@foreach($fields as $field)
    @php
        $fieldClass = ($field->params['full_width'] ?? false) ? 'crud-plugin-field--wide' : '';
    @endphp
    @if($field->type === 'password')
        <x-form.field variant="crud" :class="$fieldClass" :label="trans($field->label ?? $field->params['name'])" :for="'plugin-'.$field->params['name']" :error="'fields.'.$field->params['name']"><div class="cms-settings-control"><x-form.password :id="'plugin-'.$field->params['name']" :name="$field->params['name']" autocomplete="new-password" :meter="true" /></div></x-form.field>
        @continue
    @endif
    @if($field->type === 'text')
        <x-form.field variant="crud" :class="$fieldClass" :label="trans($field->label ?? $field->params['name'])" :for="'plugin-'.$field->params['name']" :error="'fields.'.$field->params['name']"><x-form.input :id="'plugin-'.$field->params['name']" :name="$field->params['name']" :value="$values[$field->params['name']] ?? ($field->params['value'] ?? $field->attributes['value'] ?? null)" :type="$field->attributes['type'] ?? 'text'" :dir="$field->params['input_direction'] ?? null" /></x-form.field>
        @continue
    @endif
    @if($field->type === 'select')
        @php
            $name = $field->params['name'];
            $multiple = (bool) ($field->params['multiple'] ?? false);
            $hasValue = array_key_exists($name, $values);
            $selected = $hasValue
                ? array_map('strval', $multiple ? (array) $values[$name] : [$values[$name]])
                : [];
            $hasEmptyOption = collect($field->options)->contains(fn ($option) => (string) $option->value === '');
        @endphp
        <x-form.field variant="crud" :class="$fieldClass" :label="trans($field->label ?? $name)" :for="'plugin-'.$name" :error="'fields.'.$name">
            @if($multiple && !in_array('disabled', $field->properties, true))
                <input type="hidden" name="{{ $name }}" value="">
            @endif
            <x-form.select :id="'plugin-'.$name" :name="$multiple ? $name.'[]' : $name" :multiple="$multiple" :placeholder="!$hasEmptyOption" :disabled="in_array('disabled', $field->properties, true)" :required="in_array('required', $field->properties, true)">
                @foreach($field->options as $option)
                    <option value="{{ $option->value }}" @selected($hasValue ? in_array((string) $option->value, $selected, true) : $option->selected)>{{ $option->label }}</option>
                @endforeach
            </x-form.select>
        </x-form.field>
        @continue
    @endif
    @php
        $name = $field->params['name'];
        $rendered = $field->toHtml($values[$name] ?? null, class: 'input', classParent: 'crud-field', hasErrorTagForm: false, hasErrorTagJs: false);
    @endphp
    <div class="crud-plugin-custom-field {{ $fieldClass }}">
        {!! is_array($rendered) ? ($rendered['body'] ?? '') : $rendered !!}
        <small data-error-for="fields.{{ $name }}" id="error-fields.{{ $name }}"></small>
    </div>
@endforeach
