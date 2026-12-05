@extends('site.layout')

@section('title', $title)
@section('site-main')
    <main>
        <article @class(['sample-page', 'published-article' => $article !== null])>
            @if ($article !== null)
                <header class="published-article__header">
                    <h1>{{ $title }}</h1>
                    @if ($article['excerpt'] !== '')
                        <p class="published-article__intro">{{ $article['excerpt'] }}</p>
                    @endif
                    <div class="published-article__byline">
                        <span>{{ __('site.article.byline', ['name' => $article['author']]) }}</span>
                        @if ($article['date'] !== null)
                            <time datetime="{{ $article['dateTime'] }}">{{ $article['date'] }}</time>
                        @endif
                    </div>
                </header>
            @else
                <h1>{{ $title }}</h1>
            @endif
            @if ($coverUrl !== null)
                <img class="sample-page__image" src="{{ $coverUrl }}"
                     width="1440" height="720" alt="">
            @endif
            @if ($article !== null)
                <div class="published-article__body">{!! $html !!}</div>
            @else
                {!! $html !!}
            @endif
        </article>
    </main>
@endsection
