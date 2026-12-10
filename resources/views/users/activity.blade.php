@extends('common.admin')
@section('title', __('account-activity.title'))
@section('content')
<section class="crud-page" data-account-list>
    <header class="crud-toolbar"><div><h1>{{ __('account-activity.title') }}</h1><p>{{ __('account-activity.intro') }}</p></div><div data-crud-toolbar data-list-controls><details class="crud-dropdown"><summary class="vuero-button">{{ __('users.actions') }}<x-vuero.icon name="chevron-down" size="18" /></summary><div class="crud-dropdown__menu"><button type="button" data-activity-help>{{ __('users.help') }}</button></div></details></div></header>
    @cmsHook('jobic.admin.account-activity.toolbar.after')
    <div class="crud-stats">@foreach($types as $type)<article><span>{{ __('account-activity.events.'.$type) }}</span><strong data-activity-stat>&mdash;</strong><x-vuero.icon name="activity" size="32" /></article>@endforeach</div>
    <div class="crud-list-controls" data-list-controls>
        <label class="crud-search"><x-vuero.icon name="search" size="20" /><span class="sr-only">{{ __('account-activity.search') }}</span><input type="search" data-search placeholder="{{ __('account-activity.search') }}" maxlength="100"></label>
        <div class="crud-filter-controls"><button type="button" class="vuero-button" data-open-filters><x-vuero.icon name="filter" size="18" />{{ __('users.filters') }}</button></div>
    </div>
    <div class="crud-table-card" data-table-card>
        @include('common.crud.loading', ['label' => __('users.loading')])
        <div class="crud-table-scroll"><table id="account-activity-table"><thead><tr>@foreach(['event','actor','subject'] as $column)<th scope="col">{{ __('account-activity.'.$column) }}</th>@endforeach<th scope="col">{{ __('system.date') }}</th></tr></thead><tbody></tbody></table></div>
        @include('common.crud.empty', ['title' => __('account-activity.empty'), 'hint' => __('account-activity.empty_hint')])
        <div data-table-error hidden role="alert"><span>{{ __('account-activity.failed') }}</span><button type="button" data-retry class="vuero-button">{{ __('users.retry') }}</button></div>
    </div>
    <div data-table-footer data-list-controls></div>
</section>
<dialog class="crud-filter-dialog" data-filter-dialog aria-labelledby="user-filters-title">
    <header><div><span>{{ __('account-activity.title') }}</span><h2 id="user-filters-title">{{ __('users.filters') }}</h2></div><button class="crud-icon-button" type="button" data-close-filters aria-label="{{ __('users.dismiss') }}"><x-vuero.icon name="x" /></button></header>
    <form data-filter-form class="crud-filter-form"><div class="crud-filter-fields">
        <label>{{ __('account-activity.event') }}<x-form.select name="event"><option value="">{{ __('account-activity.all') }}</option>@foreach ($filterTypes as $type)<option value="{{ $type }}">{{ __('account-activity.events.'.$type) }}</option>@endforeach</x-form.select></label>
        <label>{{ __('account-activity.period') }}<x-form.select name="days">@foreach ([7, 30, 90] as $days)<option value="{{ $days }}" @selected($days === 30)>{{ __('account-activity.periods.'.$days) }}</option>@endforeach</x-form.select></label>
    </div><footer><button class="vuero-button is-primary" type="submit">{{ __('users.apply') }}</button><button class="crud-icon-button" type="reset" aria-label="{{ __('users.reset') }}" data-tooltip="{{ __('users.reset') }}"><x-vuero.icon name="rotate" /></button></footer></form>
</dialog>
@include('common.crud.dialog')
@endsection
@push('scripts') @vite('resources/js/users/activity.js', 'vuero/build') @endpush
