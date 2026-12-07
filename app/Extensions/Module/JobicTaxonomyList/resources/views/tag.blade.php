@extends('site.layout')

@section('title', $title)

@push('styles')
    <style>{!! $stylesheet !!}</style>
@endpush

@section('site-main')
    <main class="blog-index topic-tag">
        <header class="topic-tag__hero">
            <div class="blog-index__wrap">
                <nav class="topic-tag__breadcrumb" aria-label="{{ __('site.article.breadcrumb') }}">
                    <a href="{{ route('home') }}">{{ __('site.home') }}</a>
                    <a href="{{ route('site.blog') }}">{{ __('site.blog.title') }}</a>
                    <span aria-current="page">{{ $title }}</span>
                </nav>
                <div class="topic-tag__heading">
                    <span class="topic-tag__label">{{ __('jobic-terms::module.tag_label') }}</span>
                    <h1>{{ $title }}</h1>
                    <p>{{ __('jobic-terms::module.tag_intro', ['name' => $title]) }}</p>
                    <p class="topic-tag__total">{{ $total }}</p>
                </div>
            </div>
        </header>

        <section class="blog-index__wrap topic-tag__feed" id="tag-articles" aria-label="{{ __('site.blog.articles') }}">
            <div class="blog-index__grid">
                @forelse ($articles as $article)
                    @include('site.blog.card', ['headingTag' => 'h2'])
                @empty
                    <div class="topic-tag__empty">
                        <p>{{ __('jobic-terms::module.tag_empty') }}</p>
                        <a href="{{ route('site.blog') }}#latest-articles">{{ __('site.article.browse_blog') }}</a>
                    </div>
                @endforelse
            </div>
            @include('site.blog.pagination')
            @cmsHook('jobic.site.taxonomy.tag.feed.after', ['term_id' => $termId])
        </section>

        @if ($categories !== [])
            <section class="topic-tag__categories" aria-labelledby="tag-categories-heading">
                <div class="blog-index__wrap">
                    <h2 id="tag-categories-heading">{{ __('jobic-terms::module.tag_categories') }}</h2>
                    <ul>
                        @foreach ($categories as $category)
                            <li>
                                <a href="{{ $category['url'] }}">
                                    <strong>{{ $category['name'] }}</strong>
                                    <span>{{ $category['count'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
    </main>
@endsection
