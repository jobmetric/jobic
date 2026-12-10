@extends('common.admin')
@section('title', __('invitations.title'))
@section('content')
<section class="crud-page" data-account-list>
    <header class="crud-toolbar"><div><h1>{{ __('invitations.title') }}</h1><p>{{ __('invitations.intro') }}</p></div><div data-crud-toolbar data-list-controls>@if($manage)<a class="vuero-button is-primary" href="{{ route('admin.invitations.create') }}"><x-vuero.icon name="plus" size="18" />{{ __('invitations.create') }}</a>@endif<details class="crud-dropdown"><summary class="vuero-button">{{ __('users.actions') }}<x-vuero.icon name="chevron-down" size="18" /></summary><div class="crud-dropdown__menu">@if($manage)<button type="button" data-cancel-invitations>{{ __('invitations.bulk_cancel') }}</button>@endif<button type="button" data-activity-help>{{ __('users.help') }}</button></div></details></div></header>
    @cmsHook('jobic.admin.invitations.toolbar.after')
    <div class="crud-stats">@foreach(['pending','accepted','expired','cancelled'] as $type)<article><span>{{ __('invitations.states.'.$type) }}</span><strong data-activity-stat>&mdash;</strong><x-vuero.icon name="activity" size="32" /></article>@endforeach</div>
    <div class="crud-list-controls" data-list-controls>
        <label class="crud-search"><x-vuero.icon name="search" size="20" /><span class="sr-only">{{ __('invitations.search') }}</span><input type="search" data-search placeholder="{{ __('invitations.search') }}" maxlength="100"></label>
        <div class="crud-filter-controls">@if($manage)<button type="button" class="vuero-button" data-show-selected hidden></button>@endif<button type="button" class="vuero-button" data-open-filters><x-vuero.icon name="filter" size="18" />{{ __('users.filters') }}</button></div>
    </div>
    <div class="crud-table-card" data-table-card>
        @include('common.crud.loading', ['label' => __('users.loading')])
        <div class="crud-table-scroll"><table id="invitations-table"><thead><tr>@if($manage)<th scope="col"><input type="checkbox" data-select-all aria-label="{{ __('users.select_all') }}"></th>@endif @foreach(['email', 'role', 'status', 'date'] as $column)<th scope="col">{{ __('invitations.'.$column) }}</th>@endforeach @if($manage)<th scope="col">{{ __('users.actions') }}</th>@endif</tr></thead><tbody></tbody></table></div>
        @include('common.crud.empty', ['title' => __('invitations.empty'), 'hint' => __('invitations.empty_hint')])
        <div data-table-error hidden role="alert"><span>{{ __('invitations.failed') }}</span><button type="button" data-retry class="vuero-button">{{ __('users.retry') }}</button></div>
    </div>
    <div data-table-footer data-list-controls></div>
</section>
<dialog class="crud-filter-dialog" data-filter-dialog aria-labelledby="user-filters-title">
    <header><div><span>{{ __('invitations.title') }}</span><h2 id="user-filters-title">{{ __('users.filters') }}</h2></div><button class="crud-icon-button" type="button" data-close-filters aria-label="{{ __('users.dismiss') }}"><x-vuero.icon name="x" /></button></header>
    <form data-filter-form class="crud-filter-form"><div class="crud-filter-fields">
        <label>{{ __('invitations.status') }}<x-form.select name="status"><option value="">{{ __('invitations.all') }}</option>@foreach (['pending','accepted','expired','cancelled'] as $state)<option value="{{ $state }}">{{ __('invitations.states.'.$state) }}</option>@endforeach</x-form.select></label>
    </div><footer><button class="vuero-button is-primary" type="submit">{{ __('users.apply') }}</button><button class="crud-icon-button" type="reset" aria-label="{{ __('users.reset') }}" data-tooltip="{{ __('users.reset') }}"><x-vuero.icon name="rotate" /></button></footer></form>
</dialog>
@include('common.crud.dialog')
@endsection
@push('scripts') @vite('resources/js/users/invitations.js', 'vuero/build') @endpush
