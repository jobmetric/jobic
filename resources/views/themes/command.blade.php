<form method="POST" action="{{ route('admin.settings.extensions.'.$operation) }}"
    data-theme-command="{{ $operation }}" data-theme-name="{{ $theme['name'] }}"
    @if($operation === 'activate' && !$theme['homepage']) data-theme-no-homepage @endif>
    @csrf
    <input type="hidden" name="namespace" value="{{ $theme['namespace'] }}">
    <input type="hidden" name="_version" value="{{ $theme['_version'] }}">
    <button type="submit" @class(['vuero-button', 'is-primary' => $primary])>
        @if(!$primary)<x-vuero.icon :name="$operation === 'delete' ? 'trash-2' : 'archive'" size="16" />@endif
        {{ __('extensions.'.$operation) }}
    </button>
</form>
