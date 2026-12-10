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
            <div class="crud-table-card user-profile-card__events">
                <div class="crud-table-scroll"><table>
                    <thead><tr>@foreach (['event', 'actor', 'subject'] as $column)<th scope="col">{{ __('account-activity.'.$column) }}</th>@endforeach<th scope="col">{{ __('system.date') }}</th></tr></thead>
                    <tbody>
                        @foreach ($activity as $event)
                            <tr>
                                <td>{{ $event['event'] }}@if($event['operation']) · {{ $event['operation'] }}@endif</td>
                                <td>{{ $event['actor'] ?? '—' }}</td>
                                <td>{{ $event['subject'] ?? '—' }}</td>
                                <td>{{ $event['date'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            </div>
        @else
            <p class="user-profile-card__message">{{ __('users.activity_empty') }}</p>
        @endif
    </section>
@endif
