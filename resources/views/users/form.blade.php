@extends('common.admin')
@section('title', __('users.'.($readonly ? 'view_title' : ($record ? 'edit_title' : 'create'))))
@section('content')
<form class="crud-page crud-user-form" data-user-form method="POST" action="{{ $record ? route('admin.users.update', $record->id) : route('admin.users.store') }}" @if($readonly) data-readonly @endif>
    @if($record)<input type="hidden" name="_version" value="{{ \App\Support\RecordVersion::token($record, 'users') }}">@endif
    @csrf @if($record) @method('PUT') @endif
    <header class="crud-toolbar is-sticky"><div><h1>{{ __('users.'.($readonly ? 'view_title' : ($record ? 'edit_title' : 'create'))) }}</h1></div><div data-crud-toolbar></div></header>
    @unless($readonly)<p class="crud-hint">{{ __('users.save_hint') }}</p>@endunless
    @cmsHook('jobic.admin.users.form.before', ['id' => $record?->id])
    <nav class="user-form-tabs" role="tablist" aria-label="{{ __('users.form_sections') }}">
        @foreach($readonly ? ['details_tab', 'security_tab', 'activity_tab'] : ['details_tab', 'security_tab'] as $index => $tab)
            <button type="button" role="tab" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" aria-controls="user-panel-{{ $index }}" id="user-tab-{{ $index }}" data-user-tab="{{ $index }}">{{ __('users.'.$tab) }}</button>
        @endforeach
    </nav>
    <section id="user-panel-0" role="tabpanel" aria-labelledby="user-tab-0" data-user-panel="0">
        <fieldset class="crud-form-fields" @disabled($readonly)>
            <x-form.field variant="crud" :label="__('users.name')" for="user-name" error="name"><x-form.input id="user-name" name="name" :value="old('name', $record?->name)" maxlength="100" required /></x-form.field>
            <x-form.field variant="crud" :label="__('users.email')" for="user-email" error="email"><x-form.input id="user-email" name="email" type="email" :value="old('email', $record?->email)" maxlength="255" dir="ltr" required /></x-form.field>
            @php($selectedRoles = old('role_ids', $record?->memberships()->whereNull('memberable_type')->whereNull('memberable_id')->pluck('role_id')->all() ?? []))
            <x-form.field variant="crud" :label="__('users.roles')" for="user-roles" error="role_ids"><x-form.role-select id="user-roles" :roles="$roles" :selected="$selectedRoles" /></x-form.field>
            <div class="crud-switch-field"><span>{{ __('users.status') }}</span><x-form.switch id="user-status" name="status" :label="__('users.status')" :checked="(bool)old('status', $record?->status ?? true)" /><small data-error-for="status" id="error-status"></small></div>
        </fieldset>
    </section>
    <section id="user-panel-1" role="tabpanel" aria-labelledby="user-tab-1" data-user-panel="1" hidden>
        <section class="user-profile-card" aria-labelledby="user-password-heading">
            <header class="crud-user-security-intro">
                <span><x-vuero.icon name="lock" size="21" /></span>
                <div>
                    <h2 id="user-password-heading">{{ __('users.password_title') }}</h2>
                    <p>{{ __('users.'.($readonly ? 'security_readonly' : ($record ? 'password_change_hint' : 'security_hint'))) }}</p>
                </div>
                @if($readonly && app(\App\Support\AdminAccess::class)->allows(auth()->user(), 'admin.users.manage'))
                    <a class="vuero-button user-profile-card__action" href="{{ route('admin.users.edit', $record->id) }}#user-panel-1">{{ __('users.password_change') }}</a>
                @endif
            </header>
            @unless($readonly)
            <fieldset class="crud-form-fields user-profile-card__fields">
                @foreach(['password' => 'user-password', 'password_confirmation' => 'user-password-confirmation'] as $field => $id)
                    <x-form.field variant="crud" :label="__('users.'.$field)" for="{{ $id }}" error="{{ $field }}"><div class="cms-settings-control"><x-form.password id="{{ $id }}" :name="$field" minlength="12" autocomplete="new-password" :required="!$record" aria-describedby="user-password-guidance @if($field === 'password') user-password-strength @endif" :meter="$field === 'password'" /></div></x-form.field>
                @endforeach
                <p id="user-password-guidance" class="cms-password-guidance"><x-vuero.icon name="info" size="15" />{{ __('admin.password_guidance') }}</p>
            </fieldset>
            @endunless
        </section>
        @if($record && app(\App\Support\AdminAccess::class)->allows(auth()->user(), 'admin.user_sessions.view'))
            @include('users.sessions', ['canRevokeSessions' => !auth()->user()->is($record)
                && app(\App\Support\AdminAccess::class)->allows(auth()->user(), 'admin.users.manage')
                && app(\App\Support\AdminAccess::class)->allows(auth()->user(), 'admin.user_sessions.manage')])
        @endif
    </section>
    @if($readonly)
        <section id="user-panel-2" role="tabpanel" aria-labelledby="user-tab-2" data-user-panel="2" hidden>
            @include('users.profile-activity')
            @include('users.history')
        </section>
    @endif
    @cmsHook('jobic.admin.users.form.after', ['id' => $record?->id])
</form>
@include('common.crud.dialog')
@unless($readonly)@include('users.history')@endunless
@endsection
@push('scripts') @vite('resources/js/users/form.js', 'vuero/build') @endpush
