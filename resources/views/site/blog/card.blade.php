<article class="blog-index__card">
    @if ($uuid = $covers->get($article['coverId']))
        <a class="blog-index__media" href="{{ $article['url'] }}" tabindex="-1" aria-hidden="true">
            <img src="{{ route('media.image.responsive', ['uuid' => $uuid, 'w' => 720, 'h' => 480]) }}"
                 width="720" height="480" loading="lazy" decoding="async" alt="">
        </a>
    @endif
    <div class="blog-index__copy">
        <div class="blog-index__meta">
            @if ($article['category'])
                <span class="blog-index__category">{{ \App\Support\TaxonomyPresentation::name($article['category']) }}</span>
            @endif
            @if ($article['displayDate'])
                <time datetime="{{ $article['date'] }}">{{ $article['displayDate'] }}</time>
            @endif
        </div>
        <{{ $headingTag ?? 'h3' }}><a href="{{ $article['url'] }}">{{ $article['title'] }}</a></{{ $headingTag ?? 'h3' }}>
        @if (filled($article['excerpt']))<p>{{ $article['excerpt'] }}</p>@endif
        <a class="blog-index__read" href="{{ $article['url'] }}" aria-label="{{ __('site.blog.read_named', ['title' => $article['title']]) }}">{{ __('site.blog.read') }}</a>
    </div>
</article>
