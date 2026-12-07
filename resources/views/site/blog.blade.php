@extends('site.layout')

@section('title', __('site.blog.title'))

@section('site-main')
    <main class="blog-index">
        <header class="blog-index__hero">
            <div class="blog-index__wrap">
                <div class="blog-index__hero-copy">
                    <h1>{{ __('site.blog.hero_heading') }}</h1>
                    <p>{{ __('site.blog.intro') }}</p>
                    <dl class="blog-index__stats">
                        <div><dt>{{ __('site.blog.articles') }}</dt><dd>{{ $articleCount }}</dd></div>
                        <div><dt>{{ __('site.blog.categories') }}</dt><dd>{{ $categories->count() }}</dd></div>
                    </dl>
                </div>
            </div>
        </header>

        <div class="blog-index__wrap blog-index__featured">
            @foreach (array_diff($positions, ['blog_topics', 'blog_end', 'bottom']) as $position)
                <x-layout.position :name="$position" page-type="blog" />
            @endforeach
        </div>
        @if (in_array('blog_topics', $positions, true))
            <div class="blog-index__topics">
                <div class="blog-index__wrap">
                    <x-layout.position name="blog_topics" page-type="blog" />
                </div>
            </div>
        @endif

        <section class="blog-index__wrap blog-index__latest" id="latest-articles" aria-labelledby="blog-latest-heading">
            <header class="blog-index__section-heading">
                <div>
                    <h2 id="blog-latest-heading">{{ __('site.blog.latest') }}</h2>
                    <p>{{ __('site.blog.latest_intro') }}</p>
                </div>
                @if ($categories->isNotEmpty())
                    <nav class="blog-index__filters" aria-label="{{ __('site.blog.categories') }}">
                        <a href="{{ route('site.blog') }}#latest-articles" @if($filter === null) aria-current="true" @endif>{{ __('site.blog.all_categories') }}</a>
                        @foreach ($categories as $slug => $label)
                            <a href="{{ route('site.blog', ['category' => $slug]) }}#latest-articles" @if($filter === $slug) aria-current="true" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>
                @endif
            </header>

            <div class="blog-index__grid">
                @forelse ($articles as $article)
                    @include('site.blog.card')
                @empty
                    <p class="blog-index__empty">{{ __($filter === null ? 'site.blog.empty' : 'site.blog.empty_category') }}</p>
                @endforelse
            </div>

            @include('site.blog.pagination')
        </section>
        <div class="blog-index__closing">
            <div class="blog-index__wrap">
                @foreach (array_intersect($positions, ['blog_end', 'bottom']) as $position)
                    <x-layout.position :name="$position" page-type="blog" />
                @endforeach
            </div>
        </div>
    </main>
@endsection
