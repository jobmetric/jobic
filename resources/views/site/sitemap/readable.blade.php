@extends('common.base')

@section('title', __('sitemap.title', [], 'en'))
@section('language', 'en')
@section('direction', 'ltr')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sitemap.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/sitemap.js') }}" defer></script>
@endpush

@section('body')
    <main class="sitemap-shell" data-sitemap lang="en" dir="ltr">
        <nav class="sitemap-nav">
            <a href="{{ isset($source) ? route('site.sitemap.html') : route('home') }}">
                {{ __(isset($source) ? 'sitemap.back_index' : 'sitemap.back_home', [], 'en') }}
            </a>
            <a href="{{ isset($source) ? $sitemap->file($source, $page) : route('site.sitemap.index') }}">{{ __('sitemap.xml', [], 'en') }}</a>
        </nav>
        <header class="sitemap-hero">
            <h1>{{ isset($source) ? $sitemap->label($definition['label']) : __('sitemap.title', [], 'en') }}</h1>
            <span class="sitemap-count">
                {{ isset($source) ? __('sitemap.urls', ['count' => count($entries)], 'en') : __('sitemap.files', ['count' => array_sum(array_column($groups, 'pages'))], 'en') }}
            </span>
        </header>
        @cmsHook('jobic.sitemap.view.header.after', ['source' => $source ?? null, 'page' => $page ?? null])
        @if (! isset($source))
            <section class="sitemap-fixed">
                <h2>{{ __('sitemap.fixed', [], 'en') }}</h2>
                <ul>
                    @foreach ($fixed as $link)
                        <li><a href="{{ $link['loc'] }}">{{ $sitemap->label($link['label']) }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif
        <div class="sitemap-search">
            <input type="search" data-sitemap-search autocomplete="off"
                placeholder="{{ __('sitemap.search', [], 'en') }}" aria-label="{{ __('sitemap.search', [], 'en') }}">
        </div>
        <div class="sitemap-card">
            @if (isset($source))
                <ul class="sitemap-list">
                    @foreach ($entries as $entry)
                        <li class="sitemap-row" data-sitemap-row>
                            <a href="{{ $entry['loc'] }}" dir="ltr">{{ $entry['loc'] }}</a>
                            @if ($entry['displayDate'])
                                <time datetime="{{ $entry['lastmod'] }}">{{ $entry['displayDate'] }}</time>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                @foreach ($groups as $key => $group)
                    <section class="sitemap-group" data-sitemap-group>
                        <ul class="sitemap-list">
                            @for ($number = 1; $number <= $group['pages']; $number++)
                                <li class="sitemap-row sitemap-index-row" data-sitemap-row>
                                    <a href="{{ route('site.sitemap.html.page', ['source' => $key, 'page' => $number]) }}" dir="ltr">{{ $sitemap->file($key, $number) }}</a>
                                    <span class="sitemap-row-meta">
                                        <span class="sitemap-label">{{ $sitemap->label($group['label']) }}</span>
                                        <a class="sitemap-xml" href="{{ $sitemap->file($key, $number) }}">{{ __('sitemap.xml', [], 'en') }}</a>
                                    </span>
                                </li>
                            @endfor
                        </ul>
                    </section>
                @endforeach
            @endif
            <p class="sitemap-empty" data-sitemap-empty aria-live="polite" hidden>{{ __('sitemap.empty', [], 'en') }}</p>
        </div>
        @if (isset($source) && $pages > 1)
            <nav class="sitemap-nav sitemap-paging" aria-label="{{ __('sitemap.pages', [], 'en') }}">
                @if ($page > 1)
                    <a href="{{ route('site.sitemap.html.page', ['source' => $source, 'page' => $page - 1]) }}">{{ __('posts.previous', [], 'en') }}</a>
                @endif
                <span>{{ __('posts.page', ['page' => $page, 'pages' => $pages], 'en') }}</span>
                @if ($page < $pages)
                    <a href="{{ route('site.sitemap.html.page', ['source' => $source, 'page' => $page + 1]) }}">{{ __('posts.next', [], 'en') }}</a>
                @endif
            </nav>
        @endif
        @cmsHook('jobic.sitemap.view.list.after', ['source' => $source ?? null, 'page' => $page ?? null])
    </main>
@endsection
