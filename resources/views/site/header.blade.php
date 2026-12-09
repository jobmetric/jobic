    <header class="site-home__header">
        <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif><x-brand /></a>
        @if($headerNavigation)
            {!! $headerNavigation !!}
        @else
            <span class="site-home__page-label">{{ __('site.home') }}</span>
        @endif
        @include('site.login-link')
    </header>
