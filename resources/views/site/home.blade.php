@extends('common.base')

@section('title', __('site.home'))
@section('body-class', 'site-home')

@section('body')
    @include('site.header')
    <main class="site-home__main" data-site-home>
        <h1 class="site-home__accessible-title">{{ config('app.name', 'Jobic') }}</h1>
        @foreach ($positions as $position)
            <x-layout.position :name="$position" page-type="home" />
        @endforeach
    </main>
@endsection

@section('footer')
    @include('site.footer')
@endsection
