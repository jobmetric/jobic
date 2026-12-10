@extends('common.admin')
@section('title', __('invitations.create'))

@section('content')
<form class="crud-page crud-user-form" data-invitation-form method="post" action="{{ route('admin.invitations.store') }}">
    @csrf
    <header class="crud-toolbar is-sticky">
        <div><h1>{{ __('invitations.create') }}</h1></div>
        <div data-crud-toolbar>
            <a class="vuero-button crud-cancel" href="{{ route('admin.invitations.index') }}">{{ __('users.cancel') }}</a>
            <div class="crud-split-save">
                <button class="vuero-button is-primary" type="submit" name="intent" value="save">{{ __('invitations.send') }}</button>
                <details class="crud-dropdown">
                    <summary class="vuero-button" aria-label="{{ __('invitations.send_options') }}"><x-vuero.icon name="chevron-down" size="18" /></summary>
                    <div class="crud-dropdown__menu">
                        <button type="submit" name="intent" value="new">{{ __('invitations.send_new') }}</button>
                        <button type="submit" name="intent" value="close">{{ __('invitations.send_close') }}</button>
                    </div>
                </details>
            </div>
        </div>
    </header>
    @cmsHook('jobic.admin.invitations.form.before')
    <fieldset class="crud-form-fields">
        <x-form.field variant="crud" :label="__('invitations.email')" for="invitation-email" error="email">
            <x-form.input name="email" id="invitation-email" type="email" maxlength="255" dir="ltr" required />
        </x-form.field>
        <x-form.field variant="crud" :label="__('invitations.role')" for="invitation-role" error="role_id">
            <x-form.role-select name="role_id" id="invitation-role" :roles="$roles" :multiple="false" :required="true" />
        </x-form.field>
    </fieldset>
</form>
@endsection
@push('scripts') @vite('resources/js/users/invitations.js', 'vuero/build') @endpush
