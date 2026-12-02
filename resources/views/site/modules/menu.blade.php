<nav @class(['site-menu', 'site-menu--vertical' => $vertical, 'site-menu--'.$alignment, 'site-menu--'.($variant ?? '') => isset($variant)])
    data-menu-density="{{ $density ?? 'normal' }}" @if(!($indicators ?? true)) data-menu-no-indicators @endif aria-label="{{ $name }}">
    @if($showTitle)
        <h2 class="site-menu__title">{{ $name }}</h2>
    @endif
    @include('site.modules.menu-items', ['items' => $items])
</nav>
