@php
    $access = app(\App\Support\AdminAccess::class);
    $user = auth()->user();
    $active = $theme['website_active'];
    $primary = !$active && ($theme['status'] === 'active' || in_array('activate', $theme['actions'], true))
        ? 'activate' : (in_array('install', $theme['actions'], true) ? 'install' : null);
    $secondary = $active ? [] : array_filter(array_intersect(['uninstall', 'delete'], $theme['actions']),
        fn ($operation) => $access->allows($user, 'admin.settings.extensions.'.$operation));
    $upgrade = $theme['installed'] && $theme['local'] && !$theme['owner'] && $access->allows($user, 'admin.settings.extensions.upgrade');
    $files = collect(array_keys(app(\App\Support\Layouts\ThemePreviews::class)->files($theme['namespace'])));
    $icon = $files->first(fn ($file) => str_starts_with($file, 'icon.'));
    $cover = $files->first(fn ($file) => str_starts_with($file, 'cover.'));
    $screenshots = $files->filter(fn ($file) => str_starts_with($file, 'screenshot-'))->prepend($cover)->filter()->values();
    $preview = fn ($file) => route('admin.settings.themes.preview', ['theme' => $theme['id'], 'file' => $file]);
    $version = $theme['installed_version'] ?? $theme['version'];
    $status = $active ? __('layouts.active_theme') : __('extensions.'.($theme['status'] === 'active' ? 'inactive' : $theme['status']));
    $statusIcon = $active ? 'check-circle' : match ($theme['status']) {
        'available' => 'download',
        'missing' => 'archive',
        default => 'pause',
    };
    $manifest = $theme['manifest'];
    $facts = [
        __('layouts.theme_cards.version') => $manifest['version'] ?? $version,
        __('extensions.author') => $manifest['author'] ?? '',
        __('extensions.license') => $manifest['license'] ?? '',
    ];
@endphp
<article @class(['theme-card', 'theme-card--active' => $active]) data-theme-card @if($active) data-active-theme @endif>
    <button type="button" class="theme-card__cover"
        @if($screenshots->isNotEmpty())
            data-theme-gallery aria-label="{{ __('layouts.theme_cards.preview_for', ['theme' => $theme['name']]) }}"
        @else
            data-theme-details aria-label="{{ __('layouts.theme_cards.details_for', ['theme' => $theme['name']]) }}"
        @endif>
        @if($cover || $screenshots->isNotEmpty())
            <img class="theme-card__cover-image" src="{{ $preview($cover ?? $screenshots->first()) }}" alt="" loading="lazy">
        @else
            <span class="theme-card__cover-icon">
                @if($icon)<img src="{{ $preview($icon) }}" alt="" loading="lazy">
                @else<x-vuero.icon name="layout-navbar" size="38" />@endif
            </span>
        @endif
        <span @class(['theme-card__status', 'theme-card__status--active' => $active])><x-vuero.icon :name="$statusIcon" size="15" />{{ $status }}</span>
    </button>
    <div class="theme-card__body">
        <div class="theme-card__identity">
            <h2>{{ $theme['name'] }}</h2>
            @if($version)<bdi class="theme-card__version" aria-label="{{ __('layouts.theme_cards.version') }} {{ $version }}">{{ $version }}</bdi>@endif
        </div>
        @if($theme['description'])<p>{{ $theme['description'] }}</p>@endif
        <footer>
            @if($primary && $access->allows($user, 'admin.settings.extensions.'.$primary))
                @include('themes.command', ['operation' => $primary, 'primary' => true])
            @endif
            @if($active && $theme['plugins_url'] && $access->allows($user, 'admin.settings.extensions.plugins'))
                <a class="vuero-button is-primary theme-card__settings" href="{{ $theme['plugins_url'] }}"><x-vuero.icon name="settings" size="16" />{{ __('layouts.theme_settings') }}</a>
            @endif
            <button type="button" class="vuero-button" data-theme-details>{{ __('layouts.theme_cards.details') }}</button>
            @if($secondary || $upgrade)
                <details class="crud-dropdown theme-card__options">
                    <summary class="crud-icon-button" aria-label="{{ __('extensions.more') }}"><x-vuero.icon name="more-horizontal" size="18" /></summary>
                    <div class="crud-dropdown__menu">
                        @if($upgrade)
                            <a class="vuero-button" href="{{ route('admin.settings.themes.upgrade-form', ['namespace' => $theme['namespace']]) }}"><x-vuero.icon name="refresh" size="16" />{{ __('extensions.upgrade') }}</a>
                        @endif
                        @foreach($secondary as $operation)
                            @include('themes.command', ['operation' => $operation, 'primary' => false])
                        @endforeach
                    </div>
                </details>
            @endif
        </footer>
    </div>
    <template data-theme-manifest>
        <div class="theme-manifest">
            <div class="theme-manifest__summary">
                <x-vuero.icon name="layout-navbar" size="25" />
                <div>
                    <strong>{{ $status }}</strong>
                    @if($theme['description'])<p>{{ $theme['description'] }}</p>@endif
                </div>
            </div>
            <dl>
                @foreach(array_filter($facts, fn ($value) => $value !== '') as $label => $value)
                    <div><dt>{{ $label }}</dt><dd><bdi>{{ $value }}</bdi></dd></div>
                @endforeach
                <div>
                    <dt>{{ __('extensions.depends') }}</dt>
                    <dd>
                        @if($manifest['depends'])
                            <ul>
                                @foreach($manifest['depends'] as $dependency)
                                    <li><bdi>{{ class_basename($dependency) }}</bdi></li>
                                @endforeach
                            </ul>
                        @else
                            {{ __('extensions.no_dependencies') }}
                        @endif
                    </dd>
                </div>
            </dl>
            @if($website = $manifest['homepage'] ?? $manifest['website'] ?? null)
                <a class="vuero-button" href="{{ $website }}" target="_blank" rel="noopener noreferrer"><x-vuero.icon name="external-link" size="16" />{{ __('extensions.homepage') }}</a>
            @endif
        </div>
    </template>
    @if($screenshots->isNotEmpty())
        <template data-theme-preview>
            <div class="theme-preview">
                @foreach($screenshots as $file)
                    <a href="{{ $preview($file) }}" target="_blank" rel="noopener">
                        <img src="{{ $preview($file) }}" alt="{{ __('layouts.theme_cards.screenshot', ['theme' => $theme['name'], 'number' => $loop->iteration]) }}" loading="lazy">
                    </a>
                @endforeach
            </div>
        </template>
    @endif
</article>
