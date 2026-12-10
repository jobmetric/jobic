<section class="user-sessions" data-user-sessions aria-labelledby="user-sessions-title">
    <header class="user-sessions__header">
        <div class="crud-user-security-intro">
            <span><x-vuero.icon name="shield" size="21" /></span>
            <div>
                <h2 id="user-sessions-title">{{ __('account-activity.sessions') }}</h2>
                <p>{{ __('account-activity.sessions_intro') }}</p>
            </div>
        </div>
        <div class="user-sessions__actions">
            @if($canRevokeSessions)
                <button type="button" class="vuero-button" data-sessions-revoke-all hidden>{{ __('account-activity.sessions_revoke_all') }}</button>
            @endif
            <button type="button" class="crud-icon-button" data-sessions-refresh aria-label="{{ __('users.history_refresh') }}" data-tooltip="{{ __('users.history_refresh') }}">
                <x-vuero.icon name="rotate" size="18" />
            </button>
        </div>
    </header>
    <div class="user-sessions__notice" data-sessions-notice hidden>
        <span class="user-sessions__notice-icon"><x-vuero.icon name="info" size="20" /></span>
        <p data-sessions-status role="status"></p>
        @if(app(\App\Support\AdminAccess::class)->allows(auth()->user(), 'admin.settings.session_storage'))
            <button type="button" class="vuero-button is-primary" data-sessions-enable hidden>{{ __('account-activity.storage.action') }}</button>
        @endif
    </div>
    <div class="crud-table-card" data-sessions-table hidden>
        @include('common.crud.loading', ['label' => __('users.loading')])
        <div class="crud-table-scroll" data-sessions-scroll hidden><table>
            <thead><tr>
                <th scope="col">{{ __('account-activity.session_device') }}</th>
                <th scope="col">{{ __('system.ip_address') }}</th>
                <th scope="col">{{ __('system.date') }}</th>
                @if($canRevokeSessions)<th scope="col">{{ __('users.actions') }}</th>@endif
            </tr></thead>
            <tbody></tbody>
        </table></div>
        @include('common.crud.empty', ['title' => __('account-activity.sessions_empty'), 'hint' => __('account-activity.sessions_empty_hint')])
    </div>
</section>
