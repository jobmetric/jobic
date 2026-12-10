@extends('common.auth-recovery')
@section('title', __('invitations.accept_title'))
@section('recovery-title', __('invitations.accept_title'))
@section('recovery-description', __('invitations.accept_intro'))
@section('recovery-form')
<form class="auth-form" method="POST" action="{{ route('invitation.store', $token) }}">
    @csrf
    @foreach (['name' => 'users.name', 'password' => 'users.password', 'password_confirmation' => 'users.password_confirmation'] as $name => $label)
        <div class="form-field">
            <label class="form-field__label" for="{{ $name }}">{{ __($label) }}</label>
            <input id="{{ $name }}" name="{{ $name }}" type="{{ $name === 'name' ? 'text' : 'password' }}"
                autocomplete="{{ $name === 'name' ? 'name' : 'new-password' }}" required
                @if($name === 'name') value="{{ old('name') }}" maxlength="100" @else minlength="12" @endif
                @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
        </div>
        @error($name)<small class="auth-field-error" id="{{ $name }}-error">{{ $message }}</small>@enderror
    @endforeach
    <button class="button button--primary auth-form__submit" type="submit">{{ __('invitations.accept_title') }}</button>
</form>
@endsection
