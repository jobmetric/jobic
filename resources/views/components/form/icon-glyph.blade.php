@props(['name', 'size' => 24, 'color' => null])

@if($glyph = \App\CustomFields\IconPicker\IconPicker::glyph((string) $name))
    <svg {{ $attributes->class('ui-icon') }} data-icon="{{ $name }}" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24"
        @if(is_string($color) && preg_match('/\A#[0-9a-f]{6}\z/i', $color)) style="color: {{ $color }}" @endif
        fill="{{ str_starts_with($name, 'tabler-filled-') ? 'currentColor' : 'none' }}"
        stroke="{{ str_starts_with($name, 'tabler-filled-') ? 'none' : 'currentColor' }}"
        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        {!! $glyph !!}
    </svg>
@endif
