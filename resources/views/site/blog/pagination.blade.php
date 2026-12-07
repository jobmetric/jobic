@if ($posts->hasPages())
    <nav class="blog-index__pagination" aria-label="{{ __('site.blog.pagination') }}">
        @if ($posts->previousPageUrl())
            <a href="{{ $posts->previousPageUrl() }}" rel="prev" aria-label="{{ __('site.blog.previous') }}">&larr;</a>
        @endif
        @foreach ($posts->getUrlRange(max(1, $posts->currentPage() - 2), min($posts->lastPage(), $posts->currentPage() + 2)) as $page => $url)
            <a href="{{ $url }}" @if($posts->currentPage() === $page) aria-current="page" @endif>{{ $page }}</a>
        @endforeach
        @if ($posts->nextPageUrl())
            <a href="{{ $posts->nextPageUrl() }}" rel="next" aria-label="{{ __('site.blog.next') }}">&rarr;</a>
        @endif
    </nav>
@endif
