@extends('common.admin')

@section('title', __('comments.title'))

@push('styles')
    @vite('resources/css/crud.css', 'vuero/build')
    <link rel="stylesheet" href="{{ asset('css/comments.css') }}">
@endpush

@push('scripts')
    @vite('resources/js/comments/index.js', 'vuero/build')
@endpush

@section('content')
<section class="crud-page comments-page" data-comment-queue>
    <header class="crud-toolbar">
        <h1>{{ __('comments.title') }}</h1>
        <div data-crud-toolbar>
            <details class="crud-dropdown" data-comment-menu>
                <summary class="vuero-button">{{ __('users.actions') }}<x-vuero.icon name="chevron-down" size="18" /></summary>
                <div class="crud-dropdown__menu">
                    @if ($canManage)
                        @foreach ($states as $state)
                            <button type="button" data-comment-bulk="{{ $state }}">{{ __('comments.actions.'.$state) }}</button>
                        @endforeach
                    @endif
                    <button type="button" data-comment-display-open>{{ __('comments.display.heading') }}</button>
                    <button type="button" data-comment-help>{{ __('users.help') }}</button>
                </div>
            </details>
        </div>
    </header>
    @cmsHook('jobic.admin.comments.toolbar.after')
    <div class="crud-stats" data-comment-part="stats">
        @php($stateIcons = ['pending' => 'clock', 'approved' => 'check', 'rejected' => 'x', 'spam' => 'shield'])
        @foreach ($states as $state)
            <article><span>{{ __('comments.states.'.$state) }}</span><strong data-count="{{ $state }}">&mdash;</strong><x-vuero.icon :name="$stateIcons[$state]" size="32" /></article>
        @endforeach
    </div>
    <div class="crud-list-controls">
        <div class="comments-search-group">
            <label class="crud-search"><x-vuero.icon name="search" size="20" /><span class="sr-only">{{ __('comments.search') }}</span><input type="search" data-comment-search maxlength="100" placeholder="{{ __('comments.search') }}"></label>
            @if ($canManage)
                <label class="comments-select-page">
                    <input type="checkbox" data-comment-select-page disabled aria-describedby="comments-selection-scope">
                    {{ __('comments.select_all') }}
                </label>
                <span class="sr-only" id="comments-selection-scope">{{ __('comments.selection_scope') }}</span>
            @endif
        </div>
        <div class="crud-filter-controls">
            @if ($canManage)
                <button type="button" class="vuero-button" data-comment-review hidden>{{ __('comments.review') }}</button>
            @endif
            <button type="button" class="vuero-button" data-comment-open-filters><x-vuero.icon name="filter" size="18" />{{ __('comments.filters') }}</button>
        </div>
    </div>
    <dialog class="crud-filter-dialog" data-comment-filter-dialog aria-labelledby="comment-filter-title">
        <header><div><span>{{ __('comments.title') }}</span><h2 id="comment-filter-title">{{ __('comments.filters') }}</h2></div><button class="crud-icon-button" type="button" data-comment-close-filters aria-label="{{ __('users.dismiss') }}"><x-vuero.icon name="x" /></button></header>
        <form class="crud-filter-form" data-comment-filters>
            <div class="crud-filter-fields">
                <label>{{ __('comments.author_filter') }}<x-form.input name="author" maxlength="100" /></label>
                <label>{{ __('comments.period_filter') }}<x-form.select name="period">
                    <option value="">{{ __('comments.any_time') }}</option>
                    @foreach ($periods as $period)<option value="{{ $period }}">{{ __('comments.periods.'.$period) }}</option>@endforeach
                </x-form.select></label>
                <label>{{ __('comments.source') }}<select name="source"><option value="">{{ __('comments.all') }}</option>
                    @foreach ($sources as $key => $source)<option value="{{ $key }}">{{ $source['label'] }}</option>@endforeach
                </select></label>
                <label>{{ __('comments.status') }}<select name="state"><option value="">{{ __('comments.all') }}</option>
                    @foreach ($states as $state)<option value="{{ $state }}">{{ __('comments.states.'.$state) }}</option>@endforeach
                </select></label>
                <label>{{ __('comments.sort') }}<select name="sort">
                    <option value="newest">{{ __('comments.newest') }}</option>
                    <option value="oldest">{{ __('comments.oldest') }}</option>
                </select></label>
            </div>
            <footer>
                <button type="submit" class="vuero-button is-primary">{{ __('users.apply') }}</button>
                <button type="reset" class="crud-icon-button" aria-label="{{ __('users.reset') }}" data-tooltip="{{ __('users.reset') }}"><x-vuero.icon name="rotate" /></button>
            </footer>
        </form>
    </dialog>
    <div class="crud-table-card comments-results">
        @include('common.crud.loading', ['label' => __('users.loading')])
        <div class="comments-cards" data-comment-cards></div>
        @include('common.crud.empty', ['title' => __('comments.empty'), 'hint' => __('comments.empty_hint')])
        <div data-table-error hidden role="alert">
            <span data-comment-error></span>
            <button type="button" class="vuero-button" data-comment-retry>{{ __('users.retry') }}</button>
        </div>
    </div>
    <div class="crud-table-footer">
        <div class="dataTables_length"><label>{{ __('users.length') }}
            <select data-comment-length>
                @foreach ([10, 25, 50, 100] as $length)<option value="{{ $length }}">{{ $length }}</option>@endforeach
            </select>
        </label></div>
        <span data-comment-page aria-live="polite"></span>
        <nav aria-label="{{ __('site.blog.pagination') }}"><ul class="pagination" data-comment-pagination></ul></nav>
    </div>
    <template data-comment-template>
        <article class="comment-card">
            <div class="comment-card__body">
                <header>
                    @if ($canManage)<label class="comment-card__select"><input type="checkbox" data-comment-check></label>@endif
                    <span class="comment-source" data-field="source" data-comment-part="source"></span>
                    <span class="comment-state" data-field="state" data-comment-part="state"></span>
                </header>
                <h2 class="comment-card__title" data-field="title" data-comment-part="title"></h2>
                <p data-field="preview" data-comment-part="preview" dir="auto"></p>
            </div>
            <footer>
                <div class="comment-card__author">
                    <span class="comment-card__avatar" data-comment-avatar data-comment-part="author"><x-vuero.icon name="user" size="16" /></span>
                    <div><strong data-field="author" data-comment-part="author"></strong><span class="comment-timestamp" data-comment-part="date"><x-vuero.icon name="clock" size="13" /><time data-field="date"></time></span></div>
                </div>
                <button type="button" class="vuero-button" data-comment-open><x-vuero.icon name="message" size="16" />{{ __('comments.details') }}</button>
            </footer>
        </article>
    </template>
    <dialog class="crud-dialog comment-display" data-comment-display aria-labelledby="comment-display-title">
        <header>
            <h2 id="comment-display-title">{{ __('comments.display.heading') }}</h2>
            <button type="button" class="crud-icon-button" data-comment-display-close aria-label="{{ __('comments.close') }}" autofocus><x-vuero.icon name="x" /></button>
        </header>
        <div class="crud-dialog-body">
            <p>{{ __('comments.display.description') }}</p>
            @foreach (['list' => ['stats'], 'card' => ['author', 'date', 'title', 'source', 'state', 'preview']] as $group => $options)
                <fieldset>
                    <legend>{{ __('comments.display.'.$group) }}</legend>
                    <div class="comment-display__options">
                        @foreach ($options as $option)
                            <label>
                                <span>{{ __('comments.display.'.$option) }}</span>
                                <input type="checkbox" role="switch" name="{{ $option }}" checked>
                                <span class="comment-display__switch" aria-hidden="true"></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
        <footer>
            <button type="button" class="vuero-button" data-comment-display-reset>{{ __('comments.display.reset') }}</button>
            <button type="button" class="vuero-button is-primary" data-comment-display-close>{{ __('comments.close') }}</button>
        </footer>
    </dialog>
    <dialog class="crud-dialog comment-reader" data-comment-reader aria-labelledby="comment-reader-title">
        <header>
            <h2 id="comment-reader-title">{{ __('comments.reader_title') }}</h2>
            <button type="button" class="crud-icon-button" data-comment-reader-close aria-label="{{ __('comments.close') }}" autofocus><x-vuero.icon name="x" /></button>
        </header>
        <div class="crud-dialog-body" data-comment-reader-body aria-live="polite"></div>
        @if ($canManage)<footer data-comment-reader-actions hidden></footer>@endif
    </dialog>
    <template data-comment-detail-template>
        <div class="comment-detail">
            <div class="comment-detail__author">
                <span class="comment-card__avatar" data-comment-avatar><x-vuero.icon name="user" size="16" /></span>
                <div><strong data-field="author"></strong><span class="comment-timestamp"><x-vuero.icon name="clock" size="13" /><time data-field="date"></time></span></div>
                <span class="comment-state" data-field="state"></span>
            </div>
            <p class="comment-detail__text" data-field="text" dir="auto"></p>
            <div class="comment-detail__context">
                <div>
                    <span class="comment-detail__context-label">{{ __('comments.related_content') }}</span>
                    <a data-field="title"></a>
                </div>
                <span class="comment-source" data-field="source"></span>
            </div>
        </div>
    </template>
    @include('common.crud.dialog')
    @cmsHook('jobic.admin.comments.dialog.after')
</section>
@endsection
