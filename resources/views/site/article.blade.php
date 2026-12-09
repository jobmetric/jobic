@extends('site.layout')

@section('title', $title)
@section('site-main')
    <main class="story-page">
        <article aria-labelledby="article-title">
            <header class="story-hero">
                <div class="story-wrap">
                    <nav class="story-breadcrumb" aria-label="{{ __('site.article.breadcrumb') }}">
                        <a href="{{ route('home') }}">{{ __('site.home') }}</a>
                        <a href="{{ route('site.blog') }}">{{ __('site.blog.title') }}</a>
                        @if ($topic = $topics->first())
                            <a href="{{ $topic['url'] }}">{{ $topic['name'] }}</a>
                        @endif
                    </nav>
                    <div @class(['story-hero__grid', 'story-hero__grid--illustrated' => $coverUrl !== null])>
                        <div class="story-hero__copy">
                            <h1 id="article-title">{{ $title }}</h1>
                            @if ($article['excerpt'] !== '')
                                <p class="story-hero__summary">{{ $article['excerpt'] }}</p>
                            @endif
                            <div class="story-byline">
                                <strong>{{ __('site.article.byline', ['name' => $article['author']]) }}</strong>
                                @if ($article['date'] !== null)
                                    <time datetime="{{ $article['dateTime'] }}">{{ $article['date'] }}</time>
                                @endif
                                @if ($article['minutes'] > 0)
                                    <span>{{ trans_choice('site.article.reading_time', $article['minutes']) }}</span>
                                @endif
                            </div>
                            @if ($tags->isNotEmpty())
                                <ul class="story-tags" aria-label="{{ __('site.article.tags') }}">
                                    @foreach ($tags as $tag)
                                        <li>
                                            @if ($tag['url'])
                                                <a href="{{ $tag['url'] }}">{{ $tag['name'] }}</a>
                                            @else
                                                <span>{{ $tag['name'] }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        @if ($coverUrl !== null)
                            <img class="story-hero__image" src="{{ $coverUrl }}" width="1440" height="900" alt="" fetchpriority="high" decoding="async">
                        @endif
                    </div>
                </div>
            </header>

            <div @class(['story-wrap', 'story-layout', 'story-layout--with-topics' => $topics->isNotEmpty()])>
                <div class="story-prose">
                    {!! $html !!}
                    @cmsHook('jobic.site.article.body.after', ['post_id' => $postId])
                </div>
                @if ($topics->isNotEmpty())
                    <aside class="story-sidebar" aria-labelledby="article-topics-title">
                        <h2 id="article-topics-title">{{ __('site.article.topics') }}</h2>
                        <ul>
                            @foreach ($topics as $topic)
                                <li><a href="{{ $topic['url'] }}">{{ $topic['name'] }}</a></li>
                            @endforeach
                        </ul>
                    </aside>
                @endif
            </div>
        </article>
        @includeWhen(isset($publicComments), 'comments.public')

        @if ($related !== [])
            <section class="story-related" aria-labelledby="related-articles-title">
                <div class="story-wrap">
                    <header class="story-related__header">
                        <h2 id="related-articles-title">{{ __('site.article.related') }}</h2>
                        <a href="{{ route('site.blog') }}#latest-articles">{{ __('site.article.browse_blog') }}</a>
                    </header>
                    <div class="story-related__grid">
                        @foreach ($related as $item)
                            <article class="story-card">
                                @if ($item['image'])
                                    <img src="{{ $item['image'] }}" width="720" height="450" loading="lazy" decoding="async" alt="">
                                @endif
                                <div class="story-card__copy">
                                    @if ($item['date'])
                                        <time datetime="{{ $item['dateTime'] }}">{{ $item['date'] }}</time>
                                    @endif
                                    <h3><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></h3>
                                    @if ($item['excerpt'] !== '')
                                        <p>{{ $item['excerpt'] }}</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </main>
@endsection
