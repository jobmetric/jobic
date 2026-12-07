@extends('site.layout')

@section('title', $title)

@push('styles')
    <style>{!! $stylesheet !!}</style>
@endpush

@section('site-main')
    <main class="blog-index topic-category">
        <header class="topic-tag__hero topic-category__hero">
            <div class="blog-index__wrap">
                <nav class="topic-tag__breadcrumb" aria-label="{{ __('site.article.breadcrumb') }}">
                    <a href="{{ route('home') }}">{{ __('site.home') }}</a>
                    <a href="{{ route('site.blog') }}">{{ __('site.blog.title') }}</a>
                    <span aria-current="page">{{ $title }}</span>
                </nav>
                <div @class(['topic-category__intro', 'topic-category__intro--with-cover' => $coverUrl])>
                    <div class="topic-tag__heading topic-category__heading">
                        <span class="topic-tag__label">{{ __('jobic-terms::module.category_label') }}</span>
                        <h1>{{ $title }}</h1>
                        @if ($summary !== '')
                            <p>{{ $summary }}</p>
                        @endif
                        <p class="topic-tag__total">{{ $total }}</p>
                    </div>
                    @if ($coverUrl)
                        <img class="topic-category__cover" src="{{ $coverUrl }}" width="960" height="600" alt="" fetchpriority="high" decoding="async">
                    @endif
                </div>
                @if ($children !== [])
                    <nav class="topic-category__children" aria-label="{{ __('jobic-terms::module.subcategories') }}">
                        @foreach ($children as $child)
                            <a href="{{ $child['url'] }}">
                                {{ $child['name'] }}
                                <span>{{ $child['count'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </header>

        <section class="blog-index__wrap topic-tag__feed" id="category-articles" aria-label="{{ __('site.blog.articles') }}">
            <div class="blog-index__grid">
                @forelse ($articles as $article)
                    @include('site.blog.card', ['headingTag' => 'h2'])
                @empty
                    <div class="topic-tag__empty">
                        <p>{{ __('jobic-terms::module.category_empty') }}</p>
                        <a href="{{ route('site.blog') }}#latest-articles">{{ __('site.article.browse_blog') }}</a>
                    </div>
                @endforelse
            </div>
            @include('site.blog.pagination')
            @cmsHook('jobic.site.taxonomy.category.feed.after', ['term_id' => $termId])
        </section>

        @if ($tags !== [])
            <section class="topic-tag__categories topic-category__tags" aria-labelledby="category-tags-heading">
                <div class="blog-index__wrap">
                    <h2 id="category-tags-heading">{{ __('jobic-terms::module.category_tags') }}</h2>
                    <ul>
                        @foreach ($tags as $tag)
                            <li><a href="{{ $tag['url'] }}">{{ $tag['name'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
    </main>
@endsection
