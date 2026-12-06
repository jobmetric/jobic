@php
    $name = $field->getName();
    $fieldId = 'plugin-'.$name;
    $value = $field->savedValue();
@endphp

@if($name !== 'image_id')
    <x-form.field variant="crud" :label="trans($field->getLabel())" :for="$fieldId">
        <textarea id="{{ $fieldId }}" class="input" name="{{ $name }}" rows="4" dir="{{ $field->getParams()['input_direction'] ?? 'auto' }}">{{ $value }}</textarea>
    </x-form.field>
@else
    @php
        $image = \App\Extensions\Module\JobicFreeContent\JobicFreeContent::image($value);
        $canBrowse = collect(['admin.content', 'admin.content.taxonomy.manage.any', 'admin.content.posts.manage', 'admin.content.pages.manage', 'admin.settings.seo'])
            ->contains(fn ($permission) => app(\App\Support\AdminAccess::class)->allows(auth()->user(), $permission));
        $selected = $image ? collect([app(\App\Services\Media\MediaManager::class)->transform($image)]) : collect();
    @endphp
    @if($canBrowse)
        <x-form.field variant="crud" :label="trans($field->getLabel())" for="media-module-image">
            <x-media.selector collection="module-image" scalar-name="image_id" :selected="$selected" />
        </x-form.field>
        @once
            @push('overlays')
                <x-media.picker-dialog />
            @endpush
        @endonce
    @else
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endif
@endif
