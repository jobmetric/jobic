@extends('site.layout')

@section('title', $title)
@section('site-main')
    <main>
        <article class="sample-page">
            <h1>{{ $title }}</h1>
            @if ($coverUrl !== null)
                <img class="sample-page__image" src="{{ $coverUrl }}" width="1440" height="720" alt="">
            @endif
            {!! $html !!}
        </article>
        @includeWhen(isset($publicComments), 'comments.public')
    </main>
@endsection
