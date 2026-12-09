@php
    $siteLanguages = $siteLanguages ?? [];
@endphp
@if (auth()->check() || count($siteLanguages) > 1)
    @once
        @push('scripts')
            @vite('resources/js/site/account.js', 'vuero/build')
        @endpush
    @endonce
@endif
@auth
    @php
        $siteAccount = auth()->user();
        $siteAvatar = $siteAccount->avatarUrl();
    @endphp
    <details class="site-account" data-site-account data-site-dropdown>
        <summary class="site-account__trigger" aria-label="{{ __('site.account') }}">
            <span class="site-account__avatar" aria-hidden="true">
                @if ($siteAvatar)
                    <img src="{{ $siteAvatar }}" alt="" width="32" height="32">
                @else
                    <x-vuero.icon name="user" size="17" />
                @endif
            </span>
            <x-vuero.icon name="chevron-down" size="14" class="site-account__chevron" />
        </summary>
        <div class="site-account__panel">
            <div class="site-account__identity">
                <span class="site-account__avatar" aria-hidden="true">
                    @if ($siteAvatar)
                        <img src="{{ $siteAvatar }}" alt="" width="32" height="32">
                    @else
                        <x-vuero.icon name="user" size="17" />
                    @endif
                </span>
                <bdi>{{ $siteAccount->name }}</bdi>
            </div>
            <a class="site-account__item" href="{{ route('admin.account.profile.edit') }}">
                <x-vuero.icon name="user" size="17" />
                {{ __('site.account') }}
            </a>
            @if (count($siteLanguages) > 1)
                @include('site.language-options')
            @endif
            <form method="POST" action="{{ route('logout') }}" data-site-signout>
                @csrf
                <button class="site-account__item site-account__item--danger" type="submit">
                    <x-vuero.icon name="logout" size="17" />
                    {{ __('admin.signout') }}
                </button>
            </form>
        </div>
    </details>
@else
    <div class="site-visitor-actions">
        @if (count($siteLanguages) > 1)
            <details class="site-account site-account--language" data-site-guest-language data-site-dropdown>
                <summary class="site-account__trigger" aria-label="{{ __('site.switch_language') }}" title="{{ __('site.switch_language') }}">
                    <x-vuero.icon name="globe" size="18" />
                </summary>
                <div class="site-account__panel">
                    @include('site.language-options')
                </div>
            </details>
        @endif
        <a class="site-login-link" href="{{ \Illuminate\Support\Facades\URL::signedRoute('login', ['return' => request()->getRequestUri()]) }}">
            <x-vuero.icon name="user" size="16" />
            <span>{{ __('site.login') }}</span>
        </a>
    </div>
@endauth
