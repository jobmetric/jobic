@extends('common.admin')
@php($historyTitle = $account ? __('email-history.for_user', ['name' => $account->name]) : __('email-history.title'))
@section('title', $historyTitle)
@section('content')
<section class="crud-page" data-account-list>
    <header class="crud-toolbar">
        <div>
            <h1>{{ $historyTitle }}</h1>
            @unless($account)<p>{{ __('email-history.intro') }}</p>@endunless
        </div>
        <div data-crud-toolbar data-list-controls>
            <a class="vuero-button" href="{{ $account ? route('admin.users.show', $account) : route('admin.settings.index') }}">{{ __('email-history.back') }}</a>
            <details class="crud-dropdown">
                <summary class="vuero-button">{{ __('users.actions') }}<x-vuero.icon name="chevron-down" size="18" /></summary>
                <div class="crud-dropdown__menu"><button type="button" data-activity-help>{{ __('users.help') }}</button></div>
            </details>
        </div>
    </header>
    @cmsHook('jobic.admin.email-history.toolbar.after', ['user_id' => $account?->id])
    <div class="crud-stats">
        @foreach($summary as $type)
            <article><span>{{ __('email-history.statuses.'.$type) }}</span><strong data-activity-stat>&mdash;</strong><x-vuero.icon :name="['total' => 'mail', 'accepted' => 'check', 'queued' => 'clock', 'failed' => 'alert-circle'][$type]" size="32" /></article>
        @endforeach
    </div>
    <div class="crud-list-controls" data-list-controls>
        <label class="crud-search">
            <x-vuero.icon name="search" size="20" />
            <span class="sr-only">{{ __('email-history.search') }}</span>
            <input type="search" data-search placeholder="{{ __('email-history.search') }}" maxlength="100">
        </label>
        <div class="crud-filter-controls"><button type="button" class="vuero-button" data-open-filters><x-vuero.icon name="filter" size="18" />{{ __('users.filters') }}</button></div>
    </div>
    <div class="crud-table-card" data-table-card>
        @include('common.crud.loading', ['label' => __('users.loading')])
        <div class="crud-table-scroll">
            <table><thead><tr>@foreach(['recipient', 'kind', 'status', 'date', 'updated'] as $column)<th scope="col">{{ __('email-history.'.$column) }}</th>@endforeach</tr></thead><tbody></tbody></table>
        </div>
        @include('common.crud.empty', ['title' => __('email-history.empty'), 'hint' => __('email-history.empty_hint')])
        <div data-table-error hidden role="alert"><span>{{ __('email-history.failed') }}</span><button type="button" data-retry class="vuero-button">{{ __('users.retry') }}</button></div>
    </div>
    <div data-table-footer data-list-controls></div>
</section>
<dialog class="crud-filter-dialog" data-filter-dialog aria-labelledby="email-history-filters">
    <header>
        <div><span>{{ __('email-history.title') }}</span><h2 id="email-history-filters">{{ __('users.filters') }}</h2></div>
        <button class="crud-icon-button" type="button" data-close-filters aria-label="{{ __('users.dismiss') }}"><x-vuero.icon name="x" /></button>
    </header>
    <form data-filter-form class="crud-filter-form">
        <div class="crud-filter-fields">
            @foreach(['kind' => ['kinds', $kinds], 'status' => ['statuses', $types]] as $field => [$group, $values])
                <label>{{ __('email-history.'.$field) }}<x-form.select :name="$field">
                    <option value="">{{ __('email-history.all') }}</option>
                    @foreach($values as $value)<option value="{{ $value }}">{{ __('email-history.'.$group.'.'.$value) }}</option>@endforeach
                </x-form.select></label>
            @endforeach
        </div>
        <footer>
            <button class="vuero-button is-primary" type="submit">{{ __('users.apply') }}</button>
            <button class="crud-icon-button" type="reset" aria-label="{{ __('users.reset') }}" data-tooltip="{{ __('users.reset') }}"><x-vuero.icon name="rotate" /></button>
        </footer>
    </form>
</dialog>
@include('common.crud.dialog')
@endsection
@push('scripts') @vite('resources/js/users/activity.js', 'vuero/build') @endpush
