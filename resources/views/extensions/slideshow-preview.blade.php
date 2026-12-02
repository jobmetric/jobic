@extends('common.base')
@section('title', __('site.carousel_preview'))
@section('body-class', $rozaneh ? 'site-home rozaneh-home' : 'site-home')

@push('styles')
    @if($rozaneh)<link rel="stylesheet" href="{{ asset('css/rozaneh.css') }}">@endif
    <style>
        html, body { margin: 0; overflow: hidden; }
        .site-home .slideshow-preview-content {
            inline-size: 100%;
            margin: 0;
            padding: 0;
        }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('js/slideshow-preview-size.js') }}" defer></script>
@endpush

@section('body')
    <main class="site-home__main slideshow-preview-content" data-slideshow-preview-content="{{ $device }}">
        @if($markup === null)
            <p>{{ __('site.carousel_preview_empty') }}</p>
        @else
            {!! $markup !!}
        @endif
    </main>
@endsection
