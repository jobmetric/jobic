@php
    $mobileSource = $slide['mobile_src'] ?? $slide['small_src'].' 720w, '.$slide['src'].' 1440w';
    $desktopSource = $slide['small_src'].' 720w, '.$slide['src'].' 1440w';
    $sizes = '(max-width: 42rem) 95vw, (max-width: 95rem) 92vw, 87rem';
@endphp
<picture>
    @if(isset($device))
        <source media="{{ $device === 'mobile' ? '(max-width: 42rem)' : '(width > 42rem)' }}"
            srcset="{{ $device === 'mobile' ? $mobileSource : $desktopSource }}" sizes="{{ $sizes }}">
        <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
            alt="{{ $slide['alt'] }}" @if(!$eager) loading="lazy" @endif decoding="async">
    @else
        @if(!isset($previewDevice) && $slide['mobile_src'])
            <source media="(max-width: 42rem)" srcset="{{ $slide['mobile_src'] }}">
        @endif
        <img src="{{ ($previewDevice ?? null) === 'mobile' ? ($slide['mobile_src'] ?? $slide['small_src']) : $slide['src'] }}"
            @if(($previewDevice ?? null) !== 'mobile') srcset="{{ $desktopSource }}" sizes="{{ $sizes }}" @endif
            alt="{{ $slide['alt'] }}" @if(!$eager) loading="lazy" @endif decoding="async">
    @endif
</picture>
