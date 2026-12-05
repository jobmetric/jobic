@extends('common.base')

@section('body-class', $bodyClass)

@section('body')
    @if($themeHeader)
        {!! view()->file($themeHeader, compact('headerNavigation', 'themeOptions'))->render() !!}
    @else
        @include('site.header')
    @endif
    @yield('site-main')
@endsection

@section('footer')
    @if($themeFooter)
        {!! view()->file($themeFooter)->render() !!}
    @else
        @include('site.footer')
    @endif
@endsection
