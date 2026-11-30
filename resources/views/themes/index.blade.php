@extends('common.admin')
@section('title', __('layouts.themes_title'))
@section('content')
<section class="crud-page theme-inventory">
    <header class="theme-inventory__header">
        <h1>{{ __('layouts.themes_title') }}</h1>
        <p>{{ __('layouts.themes_intro') }}</p>
    </header>
    @cmsHook('jobic.admin.themes.list.before')
    <div class="theme-gallery" data-theme-cards>
        <aside class="theme-gallery__side" aria-label="{{ __('layouts.themes_title') }}">
            <div class="theme-gallery__search-block">
                <form method="GET" action="{{ route('admin.settings.themes.index') }}" class="theme-gallery__search" data-theme-search>
                    @if($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
                    <label class="sr-only" for="theme-search">{{ __('layouts.theme_cards.search') }}</label>
                    <input id="theme-search" type="search" name="search" value="{{ $search }}" placeholder="{{ __('layouts.theme_cards.search') }}" maxlength="100"
                        @if(request()->query->has('search')) data-theme-search-focus @endif>
                    <button type="button" data-theme-search-clear aria-label="{{ __('layouts.theme_cards.clear_search') }}" @if($search === '') hidden @endif><x-vuero.icon name="x" size="17" /></button>
                    <button type="submit" aria-label="{{ __('layouts.search') }}"><x-vuero.icon name="search" size="19" /></button>
                </form>
                @if($search !== '' || $filter !== 'all')
                    <a class="theme-gallery__clear" href="{{ route('admin.settings.themes.index') }}">{{ __('layouts.clear_filters') }}</a>
                @endif
            </div>
            @if($activeTheme)
                @php
                    $activePreviews = array_keys(app(\App\Support\Layouts\ThemePreviews::class)->files($activeTheme->namespace));
                    $activeCover = collect($activePreviews)->first(fn ($file) => str_starts_with($file, 'cover.'));
                @endphp
                <section class="theme-gallery__panel theme-gallery__current">
                    <div class="theme-gallery__panel-heading">
                        <div>
                            <h2>{{ __('layouts.active_theme') }}</h2>
                            <p>{{ trans($activeTheme->info['title'] ?? $activeTheme->name) }}</p>
                        </div>
                        <span><x-vuero.icon name="check-circle" size="19" /></span>
                    </div>
                    @if($activeCover)
                        <img class="theme-gallery__current-cover" alt="" loading="lazy"
                            src="{{ route('admin.settings.themes.preview', ['theme' => hash('sha256', $activeTheme->namespace), 'file' => $activeCover]) }}">
                    @endif
                    <div class="theme-gallery__current-body">
                        <p class="theme-gallery__homepage">
                            <x-vuero.icon :name="$hasHomepage ? 'check-circle' : 'layout'" size="16" />
                            <span>{{ __($hasHomepage ? 'layouts.theme_cards.homepage_ready' : 'layouts.theme_missing_homepage') }}</span>
                        </p>
                        @if(!$hasHomepage && app(\App\Support\AdminAccess::class)->allows(auth()->user(), 'admin.settings.layouts.view'))
                            <a class="theme-gallery__clear" href="{{ route('admin.settings.layouts.index') }}">{{ __('layouts.theme_cards.manage_homepage') }}</a>
                        @endif
                        <a class="theme-gallery__visit" href="{{ route('home') }}" target="_blank" rel="noopener">
                            {{ __('layouts.theme_cards.view_website') }}
                            <x-vuero.icon name="external-link" size="16" />
                        </a>
                    </div>
                </section>
            @endif
            @if(app(\App\Support\AdminAccess::class)->allows(auth()->user(), 'admin.settings.layouts.view'))
                <a class="theme-gallery__panel theme-gallery__link" href="{{ route('admin.settings.layouts.index') }}">
                    <span><x-vuero.icon name="layout" size="18" /></span>
                    {{ __('layouts.title') }}
                    <x-vuero.icon name="chevron-right" size="15" />
                </a>
            @endif
        </aside>
        <div class="theme-gallery__results">
            <nav class="theme-gallery__filters" aria-label="{{ __('layouts.theme_cards.filters') }}">
                @foreach(array_keys($filters) as $option)
                    <a href="{{ route('admin.settings.themes.index', array_filter(['filter' => $option === 'all' ? '' : $option, 'search' => $search], fn ($value) => $value !== '')) }}"
                        @if($filter === $option) aria-current="page" @endif>
                        {{ __('layouts.theme_cards.filter_'.$option) }}
                    </a>
                @endforeach
            </nav>
            <div class="theme-card-grid">
                @forelse($themes as $theme)
                    @include('themes.card', ['theme' => $theme])
                @empty
                    <p class="theme-gallery__empty">{{ __($search === '' && $filter === 'all' ? 'layouts.theme_cards.empty' : 'extensions.search_empty') }}</p>
                @endforelse
            </div>
            @if($themes->hasPages())
                <nav class="theme-card-pagination" aria-label="{{ __('layouts.themes_title') }}">
                    @if($themes->previousPageUrl())<a class="vuero-button" rel="prev" href="{{ $themes->previousPageUrl() }}">{{ __('layouts.previous') }}</a>@endif
                    @if($themes->nextPageUrl())<a class="vuero-button" rel="next" href="{{ $themes->nextPageUrl() }}">{{ __('layouts.next') }}</a>@endif
                </nav>
            @endif
        </div>
    </div>
    @cmsHook('jobic.admin.themes.list.after')
</section>
<div class="theme-search-loading crud-loading" data-theme-search-loading role="status" hidden>
    <span class="theme-search-loading__box">
        <span class="crud-spinner" aria-hidden="true"></span>
        {{ __('extensions.loading') }}
    </span>
</div>
@include('common.crud.dialog')
@endsection
@push('scripts') @vite('resources/js/themes/index.js', 'vuero/build') @endpush
