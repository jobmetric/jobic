@extends('site.layout')

@section('title', $title)

@section('site-main')
    <main class="site-home__main blog-index">
        <a href="{{ route('site.blog') }}">{{ __('site.blog.title') }}</a>
        <h1>{{ $title }}</h1>
        <div class="blog-index__grid">
            @forelse($posts as $article)
                <article class="blog-index__card blog-index__copy">
                    <h2><a href="{{ $article['url'] }}">{{ $article['title'] }}</a></h2>
                    @if(filled($article['excerpt']))<p>{{ $article['excerpt'] }}</p>@endif
                </article>
            @empty
                <p>{{ __('site.blog.empty') }}</p>
            @endforelse
        </div>
        @if($posts->hasPages())
            <nav class="blog-index__pagination" aria-label="{{ __('site.blog.pagination') }}">
                @if($posts->previousPageUrl())<a href="{{ $posts->previousPageUrl() }}" rel="prev">{{ __('site.blog.previous') }}</a>@endif
                @if($posts->nextPageUrl())<a href="{{ $posts->nextPageUrl() }}" rel="next">{{ __('site.blog.next') }}</a>@endif
            </nav>
        @endif
    </main>
@endsection
