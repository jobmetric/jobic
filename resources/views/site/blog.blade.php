@extends('site.layout')

@section('title', __('site.blog.title'))

@section('site-main')
    <main class="site-home__main blog-index">
        <h1>{{ __('site.blog.title') }}</h1>

        @foreach ($positions as $position)
            <x-layout.position :name="$position" page-type="blog" />
        @endforeach

        <div class="blog-index__grid">
            @forelse ($articles as $article)
                <article class="blog-index__card">
                    @if ($uuid = $covers->get($article['coverId']))
                        <img src="{{ route('media.image.responsive', ['uuid' => $uuid, 'w' => 720, 'h' => 480]) }}"
                             width="720" height="480" loading="lazy" decoding="async" alt="">
                    @endif
                    <div class="blog-index__copy">
                        @if ($article['displayDate'])
                            <time datetime="{{ $article['date'] }}">{{ $article['displayDate'] }}</time>
                        @endif
                        <h2><a href="{{ $article['url'] }}">{{ $article['title'] }}</a></h2>
                        @if (filled($article['excerpt']))<p>{{ $article['excerpt'] }}</p>@endif
                    </div>
                </article>
            @empty
                <p>{{ __('site.blog.empty') }}</p>
            @endforelse
        </div>

        @if ($posts->hasPages())
            <nav class="blog-index__pagination" aria-label="{{ __('site.blog.pagination') }}">
                @if ($posts->previousPageUrl())
                    <a href="{{ $posts->previousPageUrl() }}" rel="prev">{{ __('site.blog.previous') }}</a>
                @endif
                @if ($posts->nextPageUrl())
                    <a href="{{ $posts->nextPageUrl() }}" rel="next">{{ __('site.blog.next') }}</a>
                @endif
            </nav>
        @endif
    </main>
@endsection
