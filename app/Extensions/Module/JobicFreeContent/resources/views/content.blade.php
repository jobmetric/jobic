@once
    @push('styles')
        <style>{!! $stylesheet !!}</style>
    @endpush
@endonce
@php($hasCopy = $heading !== '' || $body !== '' || ($link && $button !== ''))
<section @class([
    'free-content', 'free-content--'.$settings['layout'], 'free-placement--'.$settings['placement'],
    'free-align--'.$settings['alignment'], 'free-ratio--'.$settings['ratio'], 'free-fit--'.$settings['fit'],
    'free-focus--'.$settings['focus'], 'free-tone--'.$settings['tone'], 'free-overlay--'.$settings['overlay'],
    'module-spacing--'.$settings['spacing'], 'free-content--image-only' => !$hasCopy, 'free-content--text-only' => !$image,
]) data-free-layout="{{ $settings['layout'] }}">
    @if($image)
        <div class="free-content__media">
            @php($source = fn (int $width, int $height) => route('media.image.responsive', ['uuid' => $image->uuid, 'w' => $width, 'h' => $height]))
            @if($settings['ratio'] === 'natural' || $settings['fit'] === 'contain' || !in_array($image->mime_type, ['image/jpeg', 'image/png', 'image/webp', 'image/bmp'], true))
                <img src="{{ route('media.image.responsive', ['uuid' => $image->uuid]) }}" alt="{{ $alt }}" decoding="async" @if((string) $settings['lazy'] === '1') loading="lazy" @endif>
            @else
                <img src="{{ $source(1200, match($settings['ratio']) {'square' => 1200, 'tall' => 1500, default => 675}) }}"
                    alt="{{ $alt }}" decoding="async" @if((string) $settings['lazy'] === '1') loading="lazy" @endif>
            @endif
        </div>
    @endif
    @if($hasCopy)
        <div class="free-content__copy">
            @if($heading !== '')<h2>{{ $heading }}</h2>@endif
            @if($body !== '')<p>{{ $body }}</p>@endif
            @if($link && $button !== '')<a class="free-content__button free-button--{{ $settings['link_style'] }}" href="{{ $link }}">{{ $button }}</a>@endif
        </div>
    @endif
</section>
