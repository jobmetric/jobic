@php($sectionLabel = $showHeading ? $heading : __('site.content_module.heading_default'))
<section class="starter-articles starter-articles--{{ $layout }}" data-articles-layout="{{ $layout }}" aria-label="{{ $sectionLabel }}">
    @if($showHeading || $intro !== '')
        <header class="starter-articles__header">
            @if($showHeading)
                <h2 class="starter-articles__heading" @if($headingIcon ?? null) data-heading-icon @endif>
                    @if($headingIcon ?? null)<x-form.icon-glyph :name="$headingIcon" :color="$headingIconColor ?? null" size="28" />@endif
                    <span>{{ $heading }}</span>
                </h2>
            @endif
            @if($intro !== '')<p class="starter-articles__intro">{{ $intro }}</p>@endif
        </header>
    @endif

    @switch($layout)
        @case('table')
            <div class="starter-articles__scroll" tabindex="0" role="region" aria-label="{{ $sectionLabel }}">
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
        @case('rozaneh-ledger')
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
            <ul class="starter-articles__links" @if($layout === 'ticker') tabindex="0" aria-label="{{ $sectionLabel }}" @endif>
                @foreach($articles as $article)
                    <li>@include('site.starter.article-entry', ['details' => $layout === 'directory'])</li>
                @endforeach
            </ul>
            @break
        @case('spotlight')
        @case('split')
        @case('magazine')
        @case('digest')
        @case('rozaneh-cover')
        @case('rozaneh-courtyard')
        @case('rozaneh-alcove')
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
            <div @class(['starter-articles__grid', 'starter-articles__grid--list' => $layout === 'list']) @if(in_array($layout, ['carousel', 'rozaneh-rail'], true)) tabindex="0" role="region" aria-label="{{ $sectionLabel }}" @endif>
                @foreach($articles as $article)
                    <article>@include('site.starter.article-entry', ['details' => true])</article>
                @endforeach
            </div>
    @endswitch
</section>
