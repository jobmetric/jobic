@if($count > 1 && ($settings['arrows'] || $settings['dots'] || $settings['interval'] > 0))
    @php
        $style = $settings['controls_style'];
        $thumbnails = in_array($style, ['thumbnails', 'filmstrip', 'decks'], true);
        $textArrows = in_array($style, ['solid', 'ribbon'], true);
    @endphp
    <div class="starter-carousel-controls" data-carousel-controls hidden>
        @if($settings['arrows'])
            <button type="button" class="vuero-button starter-carousel-arrow" data-carousel-previous aria-label="{{ __('site.carousel_previous') }}">
                <x-vuero.icon :name="$style === 'chevrons' ? 'chevron-left' : 'arrow-left'" size="20" />
                @if($textArrows)<span>{{ __('layouts.previous') }}</span>@endif
            </button>
        @endif
        @if($settings['dots'])
            @if($style === 'light')
                <span class="starter-carousel-count" data-carousel-count aria-live="off"></span>
            @elseif($style === 'dial')
                <div class="starter-carousel-dial" data-carousel-dial role="progressbar" aria-valuemin="0"
                    aria-valuemax="{{ $count }}" aria-valuenow="1" aria-label="{{ __('site.carousel_progress') }}">
                    <span data-carousel-dial-number>1</span>
                </div>
            @elseif($style === 'meter')
                <progress class="starter-carousel-meter" data-carousel-meter max="{{ $count }}" value="1"
                    aria-label="{{ __('site.carousel_progress') }}"></progress>
            @else
                <div class="starter-carousel-dots">
                    @for($index = 0; $index < $count; $index++)
                        <button type="button" data-carousel-dot="{{ $index }}" aria-label="{{ __('site.carousel_go_to', ['number' => $index + 1]) }}">
                            @if($thumbnails && isset($slides[$index]['thumb_src']))
                                <img src="{{ $slides[$index]['thumb_src'] }}" alt="" loading="lazy" decoding="async" width="160" height="96">
                            @elseif($style === 'labels')
                                <span>{{ ($slides[$index]['title'] ?? '') ?: __('site.carousel_short_slide', ['number' => $index + 1]) }}</span>
                            @elseif($thumbnails || in_array($style, ['square', 'steps', 'pill_tabs'], true))
                                {{ $index + 1 }}
                            @endif
                        </button>
                    @endfor
                </div>
            @endif
        @endif
        @if($settings['interval'] > 0)
            <button type="button" class="vuero-button starter-carousel-arrow" data-carousel-autoplay aria-pressed="false"
                aria-label="{{ __('site.carousel_play') }}" data-play-label="{{ __('site.carousel_play') }}" data-pause-label="{{ __('site.carousel_pause') }}">
                <span class="starter-carousel-play"><x-vuero.icon name="play" size="16" /></span>
                <span class="starter-carousel-pause"><x-vuero.icon name="pause" size="16" /></span>
            </button>
        @endif
        @if($settings['arrows'])
            <button type="button" class="vuero-button starter-carousel-arrow" data-carousel-next aria-label="{{ __('site.carousel_next') }}">
                @if($textArrows)<span>{{ __('layouts.next') }}</span>@endif
                <x-vuero.icon :name="$style === 'chevrons' ? 'chevron-right' : 'arrow-right'" size="20" />
            </button>
        @endif
    </div>
@endif
