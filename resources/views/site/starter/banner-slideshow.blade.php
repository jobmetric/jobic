<section @include('site.starter.carousel-attributes')>
<div class="starter-carousel-viewport">
<div class="starter-slideshow" data-carousel-track tabindex="0" aria-label="{{ __('site.extensions.slideshow') }}">
    @foreach($slides as $slide)
        @php
            $button = $slide['url'] && filled($slide['button_label']);
            $caption = $settings['captions'] && (filled($slide['title']) || filled($slide['description']));
            $eager = $loop->first || (string) $loop->iteration === (string) $settings['start']
                || ($loop->last && ($settings['start'] === 'last' || ($settings['start'] === 'auto' && $settings['direction'] === 'backward')));
        @endphp
        <figure class="starter-slide starter-slide--banner" data-slide-focus="{{ $slide['focus'] }}" data-slide-duration="{{ $slide['duration'] }}">
            @if($slide['url'] && !$button)
                <a class="starter-slide__image-link" href="{{ $slide['url'] }}" aria-label="{{ $slide['title'] ?: __('site.carousel_visit_slide') }}">
                    @include('site.starter.carousel-image')
                </a>
            @else
                @include('site.starter.carousel-image')
            @endif
            @if($caption || $button)
                <figcaption>
                    @if($caption && filled($slide['title']))<h2>{{ $slide['title'] }}</h2>@endif
                    @if($caption && filled($slide['description']))<p>{{ $slide['description'] }}</p>@endif
                    @if($button)<a class="starter-slide__button" href="{{ $slide['url'] }}">{{ $slide['button_label'] }}</a>@endif
                </figcaption>
            @endif
        </figure>
    @endforeach
</div>
@include('site.starter.carousel-timer', ['count' => count($slides)])
</div>
@include('site.starter.carousel-controls', ['count' => count($slides)])
</section>
