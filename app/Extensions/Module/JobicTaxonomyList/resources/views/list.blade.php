@once
    @push('styles')
        <style>{!! $stylesheet !!}</style>
    @endpush
@endonce
<section class="term-list term-list--{{ $settings['layout'] }} module-spacing--{{ $settings['spacing'] }}"
    data-taxonomy-layout="{{ $settings['layout'] }}" @if($heading === '') aria-label="{{ __('jobic-terms::module.taxonomy') }}" @endif>
    @if($heading !== '' || $body !== '')
        <header class="term-list__header">
            @if($heading !== '')<h2>{{ $heading }}</h2>@endif
            @if($body !== '')<p>{{ $body }}</p>@endif
        </header>
    @endif
    <ul class="term-list__items" role="list">
        @foreach($items as $item)
            <li class="term-list__item">
                <a @class(['term-list__link', 'term-list__link--image' => $item['image']]) href="{{ $item['url'] }}">
                    @if($item['image'])<img src="{{ $item['image'] }}" alt="" width="640" height="480" loading="lazy" decoding="async">@endif
                    <span class="term-list__copy">
                        @if((string) $settings['show_type'] === '1')<small>{{ __('posts.'.$item['type']) }}</small>@endif
                        <strong>{{ $item['title'] }}</strong>
                        @if((string) $settings['show_count'] === '1')<small>{{ $item['count'] }}</small>@endif
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
