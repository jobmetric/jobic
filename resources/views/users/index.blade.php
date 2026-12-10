@extends('common.admin')
@section('title', __('users.title'))
@section('content')
<section class="crud-page" data-user-list>
    <header class="crud-toolbar"><div><h1>{{ __('users.title') }}</h1><p>{{ __('users.intro') }}</p></div><div data-crud-toolbar data-list-controls></div></header>
    @cmsHook('jobic.admin.users.list.before')
    <div class="crud-stats">@foreach(['total', 'active_count', 'verified_count', 'recent'] as $stat)<article><span>{{ __('users.'.$stat) }}</span><strong data-user-stat>—</strong><x-vuero.icon name="users" size="32" /></article>@endforeach</div>
    <div class="crud-list-controls" data-list-controls>
        <label class="crud-search"><x-vuero.icon name="search" size="20" /><span class="sr-only">{{ __('users.search') }}</span><input type="search" data-search placeholder="{{ __('users.search') }}" maxlength="100"></label>
        <div class="crud-filter-controls"><button type="button" class="vuero-button" data-show-selected hidden></button><button type="button" class="vuero-button" data-open-filters><x-vuero.icon name="filter" size="18" />{{ __('users.filters') }}</button></div>
    </div>
    <div class="crud-table-card" data-table-card>
        @include('common.crud.loading', ['label' => __('users.loading')])
        <div class="crud-table-scroll"><table id="user-table"><thead><tr><th><input type="checkbox" data-select-all aria-label="{{ __('users.select_all') }}"></th>@foreach(['name','email','status','verified','created_at','actions'] as $column)<th>{{ __('users.'.$column) }}</th>@endforeach</tr></thead><tbody></tbody></table></div>
        @include('common.crud.empty', ['title' => __('users.empty'), 'hint' => __('users.empty_hint')])
        <div data-table-error hidden role="alert"><span>{{ __('users.failed') }}</span><button type="button" data-retry class="vuero-button">{{ __('users.retry') }}</button></div>
    </div>
    <div data-table-footer data-list-controls></div>
    @cmsHook('jobic.admin.users.list.after')
</section>
<dialog class="crud-filter-dialog" data-filter-dialog aria-labelledby="user-filters-title">
    <header><div><span>{{ __('users.title') }}</span><h2 id="user-filters-title">{{ __('users.filters') }}</h2></div><button class="crud-icon-button" type="button" data-close-filters aria-label="{{ __('users.dismiss') }}"><x-vuero.icon name="x" /></button></header>
    <form data-filter-form class="crud-filter-form"><div class="crud-filter-fields">
        @foreach(['status' => ['1'=>'active','0'=>'inactive'], 'verified'=>['1'=>'verified_yes','0'=>'verified_no'], 'factor'=>['enabled'=>'factor_enabled','disabled'=>'factor_disabled']] as $name=>$options)
        <label>{{ __('users.'.$name) }}<select name="{{ $name }}"><option value="">{{ __('users.all') }}</option>@foreach($options as $value=>$label)<option value="{{ $value }}">{{ __('users.'.$label) }}</option>@endforeach</select></label>
        @endforeach
    </div><footer><button class="vuero-button is-primary" type="submit">{{ __('users.apply') }}</button><button class="crud-icon-button" type="reset" aria-label="{{ __('users.reset') }}" data-tooltip="{{ __('users.reset') }}"><x-vuero.icon name="rotate" /></button></footer></form>
</dialog>
@include('common.crud.dialog')
@if($bulkRoleOptions !== null)
    <dialog class="crud-dialog" data-bulk-role-dialog aria-labelledby="bulk-role-title">
        <header><span class="crud-dialog-symbol"><x-vuero.icon name="users" size="22" /></span><h2 id="bulk-role-title">{{ __('users.bulk_roles') }}</h2><button class="crud-icon-button" type="button" data-bulk-role-close aria-label="{{ __('users.dismiss') }}"><x-vuero.icon name="x" /></button></header>
        <form>
            <div class="crud-dialog-body crud-filter-fields">
                <x-form.field variant="crud" :label="__('users.roles')" for="bulk-role">
                    <x-form.role-select :roles="$bulkRoleOptions" id="bulk-role" name="role_id" :multiple="false" :required="true" />
                </x-form.field>
                <x-form.field variant="crud" :label="__('users.actions')" for="bulk-role-operation">
                    <x-form.select id="bulk-role-operation" name="operation"><option value="add">{{ __('users.bulk_roles_add') }}</option><option value="remove">{{ __('users.bulk_roles_remove') }}</option></x-form.select>
                </x-form.field>
            </div>
            <footer><button type="button" class="vuero-button" data-bulk-role-close>{{ __('users.cancel') }}</button><button type="submit" class="vuero-button is-primary">{{ __('users.bulk_roles_preview') }}</button></footer>
        </form>
    </dialog>
@endif
@endsection
@push('scripts') @vite('resources/js/users/index.js', 'vuero/build') @endpush
