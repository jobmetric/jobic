@extends('common.admin')
@section('title', __('users.'.($readonly ? 'view_title' : ($record ? 'edit_title' : 'create'))))
@section('content')
<form class="crud-page crud-user-form" data-user-form method="POST" action="{{ $record ? route('admin.users.update', $record->id) : route('admin.users.store') }}" @if($readonly) data-readonly @endif @if($readonly && $canEdit) data-inline-user-edit @endif>
    @if($record)<input type="hidden" name="_version" value="{{ \App\Support\RecordVersion::token($record, 'users') }}">@endif
    @csrf @if($record) @method('PUT') @endif
    <header class="crud-toolbar is-sticky"><div><h1>{{ __('users.'.($readonly ? 'view_title' : ($record ? 'edit_title' : 'create'))) }}</h1></div><div data-crud-toolbar></div></header>
    @unless($readonly)<p class="crud-hint">{{ __('users.save_hint') }}</p>@endunless
    @if($readonly && $canEdit)<p class="crud-hint" data-inline-edit-hint hidden>{{ __('users.save_hint') }}</p>@endif
    @cmsHook('jobic.admin.users.form.before', ['id' => $record?->id])
    <nav class="user-form-tabs" role="tablist" aria-label="{{ __('users.form_sections') }}">
        @php($tabs = ['details_tab', 'security_tab'])
        @if($readonly && $effectivePermissions !== null) @php($tabs[3] = 'access_tab') @endif
        @if($readonly && $handoff !== null) @php($tabs['handoff'] = 'handoff_title') @endif
        @if($readonly) @php($tabs[2] = 'activity_tab') @endif
        @if($readonly && isset($emailHistory)) @php($tabs['email'] = 'email_tab') @endif
        @foreach($tabs as $index => $tab)
            <button type="button" role="tab" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" aria-controls="user-panel-{{ $index }}" id="user-tab-{{ $index }}" data-user-tab="{{ $index }}">{{ __('users.'.$tab) }}</button>
        @endforeach
    </nav>
    <section id="user-panel-0" role="tabpanel" aria-labelledby="user-tab-0" data-user-panel="0">
        @php($selectedRoles = old('role_ids', $record?->memberships()->whereNull('memberable_type')->whereNull('memberable_id')->pluck('role_id')->all() ?? []))
        @if($readonly)
            <section class="user-profile-card" data-profile-summary aria-labelledby="user-summary-heading">
                <header class="crud-user-security-intro">
                    <span><x-vuero.icon name="user" size="21" /></span>
                    <div><h2 id="user-summary-heading" data-summary-name>{{ $record->name }}</h2><p><bdi dir="ltr" data-summary-email>{{ $record->email }}</bdi></p></div>
                    <strong class="crud-status user-profile-card__status @if($record->status) is-active @endif" data-summary-status>{{ __('users.'.($record->status ? 'active' : 'inactive')) }}</strong>
                </header>
                <dl class="user-profile-card__facts">
                    <div>
                        <dt>{{ __('users.roles') }}</dt>
                        <dd class="user-profile-role-list" data-summary-roles>
                            @forelse(collect($roles)->whereIn('id', $selectedRoles) as $role)
                                <span class="crud-status">{{ $role['path_label'] }}</span>
                            @empty
                                <span>{{ __('users.no_roles_assigned') }}</span>
                            @endforelse
                        </dd>
                    </div>
                </dl>
            </section>
        @endif
        @if(!$readonly || $canEdit)
        <fieldset class="crud-form-fields" @if($readonly) data-inline-user-fields hidden disabled @endif>
            <x-form.field variant="crud" :label="__('users.name')" for="user-name" error="name"><x-form.input id="user-name" name="name" :value="old('name', $record?->name)" maxlength="100" required /></x-form.field>
            <x-form.field variant="crud" :label="__('users.email')" for="user-email" error="email"><x-form.input id="user-email" name="email" type="email" :value="old('email', $record?->email)" maxlength="255" dir="ltr" required /></x-form.field>
            <x-form.field variant="crud" :label="__('users.roles')" for="user-roles" error="role_ids"><x-form.role-select id="user-roles" :roles="$roles" :selected="$selectedRoles" /></x-form.field>
            <div class="crud-switch-field"><span>{{ __('users.status') }}</span><x-form.switch id="user-status" name="status" :label="__('users.status')" :checked="(bool)old('status', $record?->status ?? true)" /><small data-error-for="status" id="error-status"></small></div>
        </fieldset>
        @endif
    </section>
    <section id="user-panel-1" role="tabpanel" aria-labelledby="user-tab-1" data-user-panel="1" hidden>
        <section class="user-profile-card" aria-labelledby="user-password-heading">
            <header class="crud-user-security-intro">
                <span><x-vuero.icon name="lock" size="21" /></span>
                <div>
                    <h2 id="user-password-heading">{{ __('users.password_title') }}</h2>
                    <p @if($readonly && $canEdit) data-user-password-description @endif>{{ __('users.'.($readonly ? ($canEdit ? 'password_inline_hint' : 'security_readonly') : 'security_hint')) }}</p>
                </div>
                @if($readonly && $canEdit)
                    <button type="button" class="vuero-button user-profile-card__action" data-edit-user-password>{{ __('users.password_change') }}</button>
                @endif
            </header>
            @if(!$readonly || $canEdit)
            <fieldset class="crud-form-fields user-profile-card__fields" @if($readonly) data-inline-user-fields hidden disabled @endif>
                @foreach(['password' => 'user-password', 'password_confirmation' => 'user-password-confirmation'] as $field => $id)
                    <x-form.field variant="crud" :label="__('users.'.$field)" for="{{ $id }}" error="{{ $field }}"><div class="cms-settings-control"><x-form.password id="{{ $id }}" :name="$field" minlength="12" autocomplete="new-password" :required="!$record" aria-describedby="user-password-guidance @if($field === 'password') user-password-strength @endif" :meter="$field === 'password'" /></div></x-form.field>
                @endforeach
                <p id="user-password-guidance" class="cms-password-guidance"><x-vuero.icon name="info" size="15" />{{ __('admin.password_guidance') }}</p>
            </fieldset>
            @endif
            @if($readonly && $canRecover)
                <div class="user-profile-card__message" data-account-recovery>
                    <div class="crud-filter-controls">
                        <button type="button" class="vuero-button" data-recovery-link>{{ __('users.recovery_link') }}</button>
                        @if(!auth()->user()->is($record) && ($record->two_factor_enabled_at || $record->two_factor_pending_at))
                            <button type="button" class="vuero-button" data-recovery-factor>{{ __('users.recovery_factor') }}</button>
                        @endif
                    </div>
                </div>
            @endif
        </section>
        @if($record && app(\App\Support\AdminAccess::class)->allows(auth()->user(), 'admin.user_sessions.view'))
            @include('users.sessions', ['canRevokeSessions' => !auth()->user()->is($record)
                && app(\App\Support\AdminAccess::class)->allows(auth()->user(), 'admin.users.manage')
                && app(\App\Support\AdminAccess::class)->allows(auth()->user(), 'admin.user_sessions.manage')])
        @endif
    </section>
    @if($readonly)
        @if($effectivePermissions !== null)
            <section id="user-panel-3" role="tabpanel" aria-labelledby="user-tab-3" data-user-panel="3" hidden>
                @include('users.access-report')
            </section>
        @endif
        @if($handoff !== null)
            <section id="user-panel-handoff" role="tabpanel" aria-labelledby="user-tab-handoff" data-user-panel="handoff" hidden>
                @include('users.handoff')
            </section>
        @endif
        <section id="user-panel-2" role="tabpanel" aria-labelledby="user-tab-2" data-user-panel="2" hidden>
            <div data-user-profile-activity>@include('users.profile-activity')</div>
            @include('users.history')
        </section>
        @if(isset($emailHistory))
            <section id="user-panel-email" role="tabpanel" aria-labelledby="user-tab-email" data-user-panel="email" hidden>
                @include('users.profile-email-history')
            </section>
        @endif
    @endif
    @cmsHook('jobic.admin.users.form.after', ['id' => $record?->id])
</form>
@include('common.crud.dialog')
@if($readonly) @include('users.profile-dialogs') @endif
@unless($readonly)@include('users.history')@endunless
@endsection
@push('scripts') @vite('resources/js/users/form.js', 'vuero/build') @endpush
