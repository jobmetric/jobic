<section class="starter-articles">
    <h2>{{ $heading }}</h2>
    <div @class(['starter-articles__grid', 'starter-articles__grid--list' => $list])>
        @foreach ($articles as $article)
            <article>
                <h3>{{ $article[0] }}</h3>
                @if($showExcerpt && filled($article[1]))
                    <p>{{ $article[1] }}</p>
                @endif
            </article>
        @endforeach
    </div>
</section>
