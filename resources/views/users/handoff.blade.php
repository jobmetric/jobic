<section class="user-handoff-card" aria-labelledby="user-handoff-title" data-handoff-card>
    <header class="crud-toolbar user-handoff-card__header">
        <div class="crud-user-security-intro">
            <span><x-vuero.icon name="file-text" size="21" /></span>
            <div><h2 id="user-handoff-title">{{ __('users.handoff_title') }}</h2><p>{{ __('users.handoff_intro') }}</p></div>
        </div>
        @if($handoff['count'])
            <button type="button" class="vuero-button is-primary" data-handoff-open>
                <x-vuero.icon name="file-text" size="17" />{{ __('users.handoff_browse') }}
            </button>
        @endif
    </header>
    @if($handoff['count'])
        @php($digits = new \NumberFormatter(app()->getLocale(), \NumberFormatter::DECIMAL))
        <div class="crud-stats user-handoff-card__stats" data-handoff-overview>
            <article class="user-handoff-card__total">
                <span>{{ __('users.handoff_transferable') }}</span>
                <strong data-handoff-total role="status">{{ $digits->format($handoff['count']) }}</strong>
                <x-vuero.icon name="check" size="30" />
            </article>
            @foreach($handoff['types'] as $type)
                <article data-handoff-type="{{ $type['key'] }}" data-count="{{ $type['count'] }}">
                    <span>{{ $type['label'] }}</span><strong>{{ $digits->format($type['count']) }}</strong>
                    <x-vuero.icon name="file-text" size="30" />
                </article>
            @endforeach
        </div>
    @endif
    @if($handoff['blocked'])
        <div class="user-handoff-card__notice" data-handoff-restricted>
            <x-vuero.icon name="info" size="19" /><span>{{ __('users.handoff_restricted') }}</span>
        </div>
    @endif
    <div class="user-handoff-card__notice" data-handoff-empty @if($handoff['count'] || $handoff['blocked']) hidden @endif>
        <x-vuero.icon name="check" size="19" /><span>{{ __('users.handoff_empty') }}</span>
    </div>
</section>
