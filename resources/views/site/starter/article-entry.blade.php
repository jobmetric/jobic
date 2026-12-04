@php
    $image = $article['image'] ?? null;
    $hasArtwork = $details && ($layout === 'list' && $image
        || in_array($layout, ['grid', 'magazine', 'spotlight', 'split', 'mosaic', 'carousel', 'journal', 'feature', 'digest'], true));
    $mark = Illuminate\Support\Str::substr(trim($article['title']), 0, 1);
@endphp
<div @class([
    'article-tile', 'article-tile--'.$layout,
    'article-tile--with-image' => $hasArtwork && $image,
    'article-tile--with-artwork' => $hasArtwork,
])>
    @if($hasArtwork)
        <div class="article-tile__art" aria-hidden="true">
            @if($image)
                <img src="{{ $image }}" alt="" width="720" height="480" loading="lazy" decoding="async">
            @else
                <span class="article-tile__monogram">{{ $mark }}</span>
            @endif
        </div>
    @endif
    <div class="article-tile__body">
        @if(($showType && isset($article['type'])) || (!($dateInTable ?? false) && ($article['displayDate'] ?? null)))
            <div class="article-tile__meta">
                @if($showType && isset($article['type']))<span>{{ __('site.content_module.types.'.$article['type']) }}</span>@endif
                @if(!($dateInTable ?? false) && ($article['displayDate'] ?? null))
                    <time datetime="{{ $article['date'] }}">{{ $article['displayDate'] }}</time>
                @endif
            </div>
        @endif
        @if(!($insideAccordion ?? false) || !empty($article['url']))
            <h3>
                @if(!empty($article['url']))<a href="{{ $article['url'] }}">{{ $article['title'] }}</a>
                @else{{ $article['title'] }}@endif
            </h3>
        @endif
        @if($details && $showExcerpt && filled($article['excerpt'] ?? null))
            @if($layout === 'quote')<blockquote><p>{{ $article['excerpt'] }}</p></blockquote>
            @else<p>{{ $article['excerpt'] }}</p>@endif
        @endif
    </div>
    @if(!empty($article['url']) && !($insideAccordion ?? false))
        <span class="article-tile__direction" aria-hidden="true">↗</span>
    @endif
</div>
