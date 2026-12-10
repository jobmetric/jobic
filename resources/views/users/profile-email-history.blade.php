<section class="user-profile-card user-profile-mail" aria-labelledby="user-email-history-heading">
    <header class="crud-user-security-intro">
        <span><x-vuero.icon name="mail" size="21" /></span>
        <div><h2 id="user-email-history-heading">{{ __('email-history.title') }}</h2><p>{{ __('email-history.recent') }}</p></div>
        <a class="vuero-button user-profile-card__action" href="{{ route('admin.users.email-history.index', $record) }}">
            <x-vuero.icon name="list" size="17" />{{ __('email-history.view_all') }}
        </a>
    </header>
    @if($emailHistory->isNotEmpty())
        <ul class="user-profile-feed__list" role="list">
            @foreach($emailHistory as $delivery)
                @php($statusIcon = ['accepted' => 'check', 'queued' => 'clock', 'failed' => 'alert-circle', 'skipped' => 'minus', 'logged' => 'file-text'][$delivery['status_code']] ?? 'mail')
                <li class="user-profile-feed__row">
                    <span class="user-profile-feed__icon"><x-vuero.icon name="mail" size="18" /></span>
                    <div class="user-profile-feed__details">
                        <strong>{{ $delivery['kind'] }}</strong>
                        <bdi dir="ltr">{{ $delivery['recipient'] }}</bdi>
                    </div>
                    <span class="user-profile-feed__date">{{ $delivery['date'] }}</span>
                    <span class="crud-status user-profile-feed__status @if($delivery['status_code'] === 'accepted') is-active @endif">
                        <x-vuero.icon :name="$statusIcon" size="14" />{{ $delivery['status'] }}
                    </span>
                </li>
            @endforeach
        </ul>
    @else
        <div class="user-profile-feed__empty">
            <span class="user-profile-feed__icon"><x-vuero.icon name="inbox" size="22" /></span>
            <strong>{{ __('email-history.empty') }}</strong>
            <p>{{ __('email-history.profile_empty_hint') }}</p>
        </div>
    @endif
</section>
