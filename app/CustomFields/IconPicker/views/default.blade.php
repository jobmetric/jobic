@php
    $name = $field->getName();
    $id = $field->getAttribute()['id'] ?? ('icon-'.\Illuminate\Support\Str::slug($name));
@endphp
<x-form.field variant="crud" :label="trans($field->getLabel() ?: $name)" :for="$id" :error="$hasErrorTagForm ? $name : null">
    <x-form.icon-picker :name="$name" :id="$id" :value="$field->getValue()"
        :disabled="in_array('disabled', $field->getProperties(), true)" />
</x-form.field>
