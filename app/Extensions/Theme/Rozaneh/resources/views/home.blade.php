@extends('common.base')

@section('title', __('site.home'))
@section('body-class', 'site-home rozaneh-home')

@php
    $languages = (string) ($themeOptions['show_language_switcher'] ?? '1') === '1'
        ? \App\Support\LocaleCatalog::all()
        : [];
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rozaneh.css') }}?v=2">
@endpush

@push('scripts')
    @if($headerNavigation || count($languages) > 1)
        <script src="{{ asset('js/rozaneh-navigation.js') }}" defer></script>
    @endif
@endpush

@section('body')
    <header id="rozaneh-top" class="rozaneh-header" tabindex="-1">
        <div class="site-home__header">
            <a href="{{ route('home') }}" aria-current="page"><x-brand compact /></a>
            @if($headerNavigation)
                {!! $headerNavigation !!}
            @else
                <span class="site-home__page-label">{{ __('site.home') }}</span>
            @endif
            @if(count($languages) > 1)
                @php($currentLanguage = $languages[app()->getLocale()])
                <details class="rozaneh-language" data-rozaneh-language>
                    <summary aria-label="{{ __('site.switch_language') }}">
                        <x-vuero.icon name="globe" size="18" />
                        <bdi lang="{{ $currentLanguage['locale'] }}">{{ $currentLanguage['name'] }}</bdi>
                        <x-vuero.icon name="chevron-down" size="14" />
                    </summary>
                    <form method="post" action="{{ route('site.language') }}" class="rozaneh-language__options" aria-label="{{ __('site.switch_language') }}">
                        @csrf
                        @foreach($languages as $language)
                            @if($language['locale'] === app()->getLocale())
                                <span aria-current="true">
                                    <bdi lang="{{ $language['locale'] }}">{{ $language['name'] }}</bdi>
                                    <x-vuero.icon name="check" size="16" />
                                </span>
                            @else
                                <button type="submit" name="locale" value="{{ $language['locale'] }}">
                                    <bdi lang="{{ $language['locale'] }}">{{ $language['name'] }}</bdi>
                                </button>
                            @endif
                        @endforeach
                    </form>
                </details>
            @endif
        </div>
    </header>

    <main class="site-home__main" data-site-home data-rozaneh-home>
        <h1 class="site-home__accessible-title">{{ config('app.name', 'Jobic') }}</h1>
        @foreach($positions as $position)
            <x-layout.position :name="$position" page-type="home" />
        @endforeach
    </main>
@endsection

@section('footer')
    {!! view()->file($themeViewDirectory.'/footer.blade.php')->render() !!}
@endsection
