@php($decisions = collect($effectivePermissions)->groupBy('decision'))
<section class="user-access-report" aria-labelledby="access-report-title">
    <header class="crud-user-security-intro">
        <span><x-vuero.icon name="shield" size="21" /></span>
        <div><h2 id="access-report-title">{{ __('users.access_tab') }}</h2><p>{{ __('users.access_intro') }}</p></div>
    </header>
    @include('roles.permission-columns', [
        'selectedPermissions' => [
            'allow' => $decisions->get('allowed', collect())->pluck('key')->all(),
            'deny' => $decisions->get('denied', collect())->pluck('key')->all(),
        ],
        'hints' => ['allow' => __('users.access_allow_hint'), 'deny' => __('users.access_deny_hint')],
        'readonly' => true,
    ])
</section>
