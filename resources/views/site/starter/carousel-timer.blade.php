@if($count > 1 && $settings['interval'] > 0 && $settings['timer'] !== 'off')
    @php
        $timer = $settings['timer'];
        $family = match ($timer) {
            'line', 'bottom_line', 'centered_line', 'segmented_timer', 'striped_timer', 'glow_timer',
            'framed_line', 'dot_timer', 'block_timer' => 'bar',
            'ring', 'arc_timer', 'halo_timer', 'clock_timer' => 'dial',
            'vertical_timer' => 'vertical',
            default => 'label',
        };
    @endphp
    <div class="starter-carousel-timer starter-carousel-timer--{{ $timer }}"
        data-carousel-timer="{{ $timer }}" data-timer-family="{{ $family }}"
        data-timer-unit="{{ __('site.carousel_remaining_seconds') }}" role="timer" aria-live="off" hidden>
        <span data-carousel-remaining></span>
        @if($timer === 'hourglass_timer')
            <span class="starter-carousel-hourglass" aria-hidden="true"></span>
        @endif
        @if($timer !== 'seconds_display' && in_array($family, ['dial', 'label'], true))
            <span data-carousel-timer-digit aria-hidden="true"></span>
        @endif
    </div>
@endif
