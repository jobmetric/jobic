@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/comments.css') }}">
    @endpush
    @push('scripts')
        @vite('resources/js/comments/index.js', 'vuero/build')
    @endpush
@endonce
<section class="public-comments" id="comments" aria-labelledby="public-comments-title">
    <h2 id="public-comments-title">{{ __('comments.title') }}</h2>
    @if (session('comment_notice'))
        <p role="status">{{ session('comment_notice') }}</p>
    @endif
    @auth
        <form method="POST" action="{{ route('site.comments.store', $commentPostId) }}" data-comment-submit>
            @csrf
            <label for="comment-text">{{ __('comments.your_comment') }}</label>
            <textarea id="comment-text" name="text" rows="4" minlength="2" maxlength="4000" required
                @error('text') aria-invalid="true" aria-describedby="comment-error" @enderror>{{ old('text') }}</textarea>
            @error('text')<p id="comment-error" role="alert">{{ $message }}</p>@enderror
            <button type="submit">{{ __('comments.submit') }}</button>
        </form>
    @else
        <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('login', ['return' => request()->getRequestUri()]) }}">{{ __('comments.sign_in') }}</a>
    @endauth
    <ul class="public-comments__list">
        @forelse ($publicComments as $comment)
            <li>
                <strong>{{ $comment->user?->name ?? __('comments.unknown_author') }}</strong>
                <time datetime="{{ $comment->created_at?->toIso8601String() }}">{{ \App\Support\LocalizedDate::format($comment->created_at, withTime: false) }}</time>
                <p>{{ $comment->text }}</p>
            </li>
        @empty
            <li>{{ __('comments.empty_public') }}</li>
        @endforelse
    </ul>
    @if ($publicComments->hasPages())
        <nav class="blog-index__pagination" aria-label="{{ __('site.blog.pagination') }}">
            @if ($publicComments->previousPageUrl())<a href="{{ $publicComments->previousPageUrl() }}" rel="prev">{{ __('site.blog.previous') }}</a>@endif
            @if ($publicComments->nextPageUrl())<a href="{{ $publicComments->nextPageUrl() }}" rel="next">{{ __('site.blog.next') }}</a>@endif
        </nav>
    @endif
</section>
