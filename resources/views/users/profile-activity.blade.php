@if($invitation)
    <section class="user-profile-card" aria-labelledby="user-invitation-title">
        <header class="crud-user-security-intro">
            <span><x-vuero.icon name="mail" size="21" /></span>
            <div><h2 id="user-invitation-title">{{ __('users.invitation_summary') }}</h2></div>
            <strong class="crud-status user-profile-card__status">{{ $invitation['status'] }}</strong>
        </header>
        <dl class="user-profile-card__facts">
            <div><dt>{{ __('users.invitation_sender') }}</dt><dd>{{ $invitation['sender'] ?? '—' }}</dd></div>
            <div><dt>{{ __('invitations.role') }}</dt><dd>{{ $invitation['role'] ?? '—' }}</dd></div>
            <div><dt>{{ __('users.invitation_created') }}</dt><dd>{{ $invitation['created'] ?? '—' }}</dd></div>
            <div>
                <dt>{{ $invitation['accepted'] ? __('users.invitation_accepted') : __('invitations.date') }}</dt>
                <dd>{{ $invitation['accepted'] ?? $invitation['expires'] ?? '—' }}</dd>
            </div>
        </dl>
    </section>
@endif
@if($activity !== null)
    <section class="user-profile-card" aria-labelledby="user-activity-heading">
        <header class="crud-user-security-intro">
            <span><x-vuero.icon name="activity" size="21" /></span>
            <div><h2 id="user-activity-heading">{{ __('users.activity_tab') }}</h2><p>{{ __('users.activity_summary') }}</p></div>
        </header>
        @if($activity->isNotEmpty())
            <ul class="user-profile-feed__list" role="list">
                @foreach($activity as $event)
                    <li class="user-profile-feed__row user-profile-feed__row--activity">
                        <span class="user-profile-feed__icon"><x-vuero.icon name="activity" size="18" /></span>
                        <div class="user-profile-feed__details">
                            <strong>{{ $event['operation'] ?: $event['event'] }}</strong>
                            @if($event['operation'])<span class="user-profile-feed__category">{{ $event['event'] }}</span>@endif
                            <dl class="user-profile-feed__people">
                                @foreach(['actor', 'subject'] as $field)
                                    @if(filled($event[$field]))
                                        <div><dt>{{ __('account-activity.'.$field) }}</dt><dd><bdi>{{ $event[$field] }}</bdi></dd></div>
                                    @endif
                                @endforeach
                            </dl>
                        </div>
                        <span class="user-profile-feed__date">
                            <x-vuero.icon name="clock" size="14" />{{ $event['date'] }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="user-profile-feed__empty">
                <span class="user-profile-feed__icon"><x-vuero.icon name="activity" size="22" /></span>
                <p>{{ __('users.activity_empty') }}</p>
            </div>
        @endif
    </section>
@endif
