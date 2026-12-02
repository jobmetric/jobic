@php($socialProfiles = app(\App\Services\Settings\SocialNetworks::class)->configured())
<footer class="rozaneh-footer">
    <div class="rozaneh-footer__inner">
        <div class="rozaneh-footer__top">
            <a href="{{ route('home') }}"><x-brand /></a>
            <a class="rozaneh-footer__back" href="#rozaneh-top">
                {{ __('site.back_to_top') }}
                <x-vuero.icon name="chevron-up" size="17" />
            </a>
        </div>
        <div class="rozaneh-footer__bottom">
            <nav class="rozaneh-footer__links" aria-label="{{ __('site.footer_links') }}">
                <a href="{{ route('legal.privacy') }}">{{ __('legal.privacy.title') }}</a>
                <a href="{{ route('legal.cookies') }}">{{ __('legal.cookies.title') }}</a>
            </nav>
            @if($socialProfiles !== [])
                <div class="rozaneh-footer__social">
                    @foreach($socialProfiles as $profile)
                        <a href="{{ $profile['url'] }}" aria-label="{{ $profile['name'] }}" title="{{ $profile['name'] }}">
                            <x-vuero.icon :name="$profile['icon']" size="19" />
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</footer>
