@props([
    'roles',
    'selected' => [],
    'name' => 'role_ids[]',
    'id' => 'role-ids',
    'multiple' => true,
    'required' => false,
])

@php($selectedIds = array_map('strval', (array) $selected))

<x-form.select :id="$id" :name="$name" :multiple="$multiple" :required="$required">
    @unless($multiple)
        <option value="">{{ __('admin.options.select') }}</option>
    @endunless
    @foreach($roles as $role)
        <option
            value="{{ $role['id'] }}"
            data-role-path="{{ $role['path_label'] }}"
            @selected(in_array((string) $role['id'], $selectedIds, true))
        >{{ $role['path_label'] }}</option>
    @endforeach
</x-form.select>
