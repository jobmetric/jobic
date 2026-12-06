@extends('common.base')
@section('title', $title)
@section('body-class', $rozaneh ? 'site-home rozaneh-home' : 'site-home')

@push('styles')
    @if($rozaneh)<link rel="stylesheet" href="{{ asset('css/rozaneh.css') }}?v=2">@endif
    <style>
        @if(\App\Support\LocaleCatalog::direction() === 'rtl')
        @foreach(['regular' => '400', 'medium' => '500 600', 'bold' => '700 900'] as $weight => $range)
        @font-face {
            font-family: PreviewIRANSans;
            src: url('{{ route('site.preview-font', ['weight' => $weight]) }}') format('woff2');
            font-style: normal;
            font-weight: {{ $range }};
            font-display: swap;
        }
        @endforeach
        html[dir="rtl"] {
            --font-sans: PreviewIRANSans, Tahoma, sans-serif;
            --font-alt: var(--font-sans);
            font-family: var(--font-sans);
        }
        @endif
        html, body { margin: 0; @if($edgeToEdge) overflow: hidden; @endif }
        .site-home .slideshow-preview-content {
            inline-size: 100%;
            margin: 0;
            padding: 0;
        }
        @unless($edgeToEdge)
        .site-home .slideshow-preview-content { padding: clamp(.75rem, 3vw, 1.5rem); }
        @endunless
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('js/slideshow-preview-size.js') }}" defer></script>
@endpush

@section('body')
    @php
        $markup = $renderModule();
    @endphp
    <main class="site-home__main slideshow-preview-content" data-slideshow-preview-content="{{ $device }}">
        @if($markup === null)
            <p>{{ $empty }}</p>
        @else
            {!! $markup !!}
        @endif
    </main>
@endsection
