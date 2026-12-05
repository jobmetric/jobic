@extends('common.base')

@section('title', __('site.home'))
@section('body-class', 'site-home rozaneh-home')

@section('body')
    {!! view()->file($themeViewDirectory.'/header.blade.php', compact('headerNavigation', 'themeOptions'))->render() !!}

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
