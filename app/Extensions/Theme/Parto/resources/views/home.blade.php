@extends('common.base')

@section('title', __('site.home'))
@section('body-class', 'site-home flat-site')

@push('styles')
    <style>
        .flat-site { background: var(--surface-soft, #f4f6f8); }
        .flat-site .site-home__header,
        .flat-site .site-home__main { inline-size: min(92%, 72rem); }
        .flat-site .flat-site__header { min-block-size: 4.25rem; border-block-end: 1px solid var(--border, #dee5eb); }
        .flat-site__intro { padding-block: clamp(2rem, 6vw, 4.5rem) 2rem; }
        .flat-site__intro h1 { font-size: clamp(2.3rem, 7vw, 4.5rem); font-weight: 800; line-height: 1.15; }
        .flat-site__intro p { margin-block: .5rem; color: var(--text-soft, #516174); }
        .flat-site__intro p:first-child { color: var(--primary, #087e68); font-weight: 700; }
        .flat-site .starter-slideshow,
        .flat-site .starter-articles article { border-radius: .35rem; box-shadow: none; }
        .flat-site .starter-slide:not(.starter-slide--banner) {
            min-block-size: var(--carousel-height, var(--carousel-ratio-height, clamp(14rem, 34vw, 25rem)));
            background: #d9eee8;
            color: #102c2d;
        }
        .flat-site .starter-slide:not(.starter-slide--banner) :is(h2, p, span) { color: inherit; }
        .flat-site .starter-slide:not(.starter-slide--banner) > p:first-child { color: #23594e; }
        .flat-site .starter-articles article { background: var(--surface, #fff); border: 1px solid var(--border, #dee5eb); }
        .flat-site__columns { display: grid; gap: 1.5rem; }
        .flat-site__columns > * { min-inline-size: 0; }
        @media (min-width: 850px) {
            .flat-site__columns--with-sidebar { grid-template-columns: minmax(0, 1fr) minmax(14rem, 26%); }
            .flat-site__columns aside .starter-articles__grid { grid-template-columns: minmax(0, 1fr); }
        }
    </style>
@endpush

@section('body')
    <header class="site-home__header flat-site__header">
        <a href="{{ route('home') }}" aria-current="page"><x-brand /></a>
        <span class="site-home__page-label">{{ __('site.home') }}</span>
    </header>
    <main class="site-home__main" data-site-home data-flat-theme>
        <div class="flat-site__intro">
            <p>{{ __('site.flat_theme.sample') }}</p>
            <h1>{{ __('site.flat_theme.title') }}</h1>
            <p>{{ __('site.flat_theme.description') }}</p>
        </div>
        <x-layout.position name="top" page-type="home" />
        @php
            $sidebar = trim(app(\App\Support\Layouts\SiteLayoutRenderer::class)->render('sidebar', 'home'));
        @endphp
        <div @class(['flat-site__columns', 'flat-site__columns--with-sidebar' => $sidebar !== ''])>
            <div><x-layout.position name="content" page-type="home" /></div>
            @if($sidebar !== '')
                <aside aria-label="{{ __('site.flat_theme.positions.sidebar') }}">{!! $sidebar !!}</aside>
            @endif
        </div>
        <x-layout.position name="bottom" page-type="home" />
    </main>
@endsection
