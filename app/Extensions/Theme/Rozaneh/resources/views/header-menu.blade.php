@php
    $mode = match ($display ?? 'mega') {
        'mega' => 'mega',
        'cards' => 'cards',
        'tree' => 'tree',
        'columns' => 'columns',
        'directory' => 'directory',
        'tiles' => 'tiles',
        default => 'standard',
    };
@endphp
<div class="rozaneh-navigation" data-rozaneh-navigation data-menu-mode="{{ $mode }}"
    dir="{{ \App\Support\LocaleCatalog::direction() }}"
    data-menu-density="{{ $density ?? 'normal' }}" data-menu-trigger="{{ $trigger ?? 'click' }}"
    @if(!($indicators ?? true)) data-menu-no-indicators @endif
    data-menu-alignment="{{ $alignment ?? 'start' }}" @if($vertical ?? false) data-menu-vertical @endif>
    <button type="button" class="rozaneh-navigation__toggle" data-rozaneh-menu-toggle
        aria-expanded="false" aria-controls="rozaneh-main-menu" hidden>
        <x-vuero.icon name="menu" size="20" />
        {{ __('site.main_menu') }}
    </button>
    <nav id="rozaneh-main-menu" class="site-header-menu" aria-label="{{ __('site.main_menu') }}">
        @if(($showTitle ?? false) && filled($name ?? null))
            <p class="rozaneh-navigation__name"><bdi>{{ $name }}</bdi></p>
        @endif
        <ul>
            @foreach($items as $item)
                <li>
                    @if($item['children'])
                        <details data-rozaneh-menu-branch>
                            <summary><bdi>{{ $item['label'] }}</bdi><x-vuero.icon name="chevron-down" size="14" /></summary>
                            <div class="site-header-menu__submenu rozaneh-mega-menu">
                                @if($item['url'] || $mode === 'mega')
                                    <div class="rozaneh-mega-menu__heading">
                                        @if($item['url'])
                                            <a class="rozaneh-navigation__branch-link" href="{{ $item['url'] }}"><bdi>{{ $item['label'] }}</bdi></a>
                                        @else
                                            <strong><bdi>{{ $item['label'] }}</bdi></strong>
                                        @endif
                                    </div>
                                @endif
                                @if(in_array($mode, ['tree', 'standard', 'directory'], true))
                                    @include('site.modules.menu-items', ['items' => $item['children'], 'collapsible' => $mode === 'tree', 'recursiveDisclosure' => $mode === 'tree'])
                                @else
                                <ul class="rozaneh-mega-menu__groups">
                                    @foreach($item['children'] as $group)
                                        <li>
                                            @if($group['url'])
                                                <a href="{{ $group['url'] }}"><bdi>{{ $group['label'] }}</bdi></a>
                                            @else
                                                <strong><bdi>{{ $group['label'] }}</bdi></strong>
                                            @endif
                                            @if($group['children'])
                                                @include('site.modules.menu-items', ['items' => $group['children'], 'collapsible' => true, 'recursiveDisclosure' => true])
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                                @endif
                            </div>
                        </details>
                    @elseif($item['url'])
                        <a href="{{ $item['url'] }}" @if(rtrim($item['url'], '/') === rtrim(url()->current(), '/')) aria-current="page" @endif><bdi>{{ $item['label'] }}</bdi></a>
                    @else
                        <span @class(['site-menu__separator' => $item['separator']])>{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
</div>
