<div class="site-account__languages" data-site-language-options>
    <p class="site-account__languages-title">{{ __('admin.language') }}</p>
    @foreach ($siteLanguages as $language)
        @if ($language['locale'] === app()->getLocale())
            <span class="site-account__item site-account__language" aria-current="true">
                <bdi lang="{{ $language['locale'] }}">{{ $language['name'] }}</bdi>
                <x-vuero.icon name="check" size="15" />
            </span>
        @else
            <form method="POST" action="{{ route('site.language') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ $language['locale'] }}">
                <button class="site-account__item site-account__language" type="submit">
                    <bdi lang="{{ $language['locale'] }}">{{ $language['name'] }}</bdi>
                </button>
            </form>
        @endif
    @endforeach
</div>
