<section class="starter-articles starter-articles--{{ $layout }}" data-articles-layout="{{ $layout }}" aria-label="{{ $heading }}">
    @if($showHeading)<h2>{{ $heading }}</h2>@endif
    @if($sampleNotice)<p>{{ __('site.content_module.sample_heading') }}</p>@endif
    @if($intro !== '')<p class="starter-articles__intro">{{ $intro }}</p>@endif

    @switch($layout)
        @case('table')
            <div class="starter-articles__scroll" tabindex="0" role="region" aria-label="{{ $heading }}">
                <table>
                    <thead><tr><th scope="col">{{ __('site.content_module.article_column') }}</th>@if($showDate)<th scope="col">{{ __('site.content_module.date_column') }}</th>@endif</tr></thead>
                    <tbody>
                        @foreach($articles as $article)
                            <tr><td>@include('site.starter.article-entry', ['details' => true, 'dateInTable' => true])</td>
                                @if($showDate)<td>@if($article['displayDate'] ?? null)<time datetime="{{ $article['date'] }}">{{ $article['displayDate'] }}</time>@endif</td>@endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @break
        @case('accordion')
            <div class="starter-articles__accordion">
                @foreach($articles as $article)
                    <details>
                        <summary>{{ $article['title'] }}</summary>
                        @include('site.starter.article-entry', ['details' => true, 'insideAccordion' => true])
                    </details>
                @endforeach
            </div>
            @break
        @case('timeline')
        @case('ranked')
        @case('journal')
            <ol class="starter-articles__sequence">
                @foreach($articles as $article)
                    <li>@include('site.starter.article-entry', ['details' => true])</li>
                @endforeach
            </ol>
            @break
        @case('headlines')
        @case('ticker')
        @case('directory')
        @case('compact')
            <ul class="starter-articles__links" @if($layout === 'ticker') tabindex="0" aria-label="{{ $heading }}" @endif>
                @foreach($articles as $article)
                    <li>@include('site.starter.article-entry', ['details' => $layout === 'directory'])</li>
                @endforeach
            </ul>
            @break
        @case('spotlight')
        @case('split')
        @case('magazine')
        @case('digest')
            <div class="starter-articles__lead-layout">
                @foreach($articles as $article)
                    @if($loop->first)
                        <article class="starter-articles__lead">@include('site.starter.article-entry', ['details' => true])</article>
                        @if(!$loop->last)<div class="starter-articles__support" aria-label="{{ __('site.content_module.more_articles') }}">@endif
                    @else
                        <article>@include('site.starter.article-entry', ['details' => $layout !== 'spotlight'])</article>
                        @if($loop->last)</div>@endif
                    @endif
                @endforeach
            </div>
            @break
        @default
            <div @class(['starter-articles__grid', 'starter-articles__grid--list' => $layout === 'list']) @if($layout === 'carousel') tabindex="0" role="region" aria-label="{{ $heading }}" @endif>
                @foreach($articles as $article)
                    <article>@include('site.starter.article-entry', ['details' => true])</article>
                @endforeach
            </div>
    @endswitch
</section>
