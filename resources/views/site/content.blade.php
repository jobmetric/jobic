@extends('common.base')

@section('title', $title)

@section('body')
    <main>
        <article>
            <h1>{{ $title }}</h1>
            {!! $html !!}
        </article>
    </main>
@endsection
