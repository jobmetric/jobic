@php
    $languages = (string) ($themeOptions['show_language_switcher'] ?? '1') === '1'
        ? \App\Support\LocaleCatalog::all()
        : [];
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rozaneh.css') }}?v=2">
@endpush

@push('scripts')
    @if($headerNavigation)
        <script src="{{ asset('js/rozaneh-navigation.js') }}" defer></script>
    @endif
@endpush

    <header id="rozaneh-top" class="rozaneh-header" tabindex="-1">
        <div class="site-home__header">
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif><x-brand compact /></a>
            @if($headerNavigation)
                {!! $headerNavigation !!}
            @else
                <span class="site-home__page-label">{{ __('site.home') }}</span>
            @endif
            @include('site.login-link', ['siteLanguages' => $languages])
        </div>
    </header>
