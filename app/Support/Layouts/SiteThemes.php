<?php

declare(strict_types=1);

namespace App\Support\Layouts;

use App\Contracts\ThemeHeaderNavigation;
use App\Support\Extensions\Runtime;
use JobMetric\Extension\Models\Extension;
use JobMetric\Setting\Facades\Setting;
use ReflectionClass;

/**
 * Resolve standard Theme extensions and the website's active Theme selection.
 */
class SiteThemes
{
    /**
     * Create the Theme catalog.
     *
     * @param ThemeManifest $manifest
     *
     * @return void
     */
    public function __construct(private readonly ThemeManifest $manifest)
    {
    }

    /**
     * Build the stable storage key, retaining the original keys for renamed bundled themes.
     *
     * @param Extension $extension
     *
     * @return string
     */
    public function key(Extension $extension): string
    {
        return match ($extension->namespace) {
            \App\Extensions\Theme\Rozaneh\Rozaneh::class => 'theme_jobic_starter_theme',
            \App\Extensions\Theme\Parto\Parto::class => 'theme_jobic_flat_theme',
            default => 'theme_'.strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $extension->name) ?? $extension->name),
        };
    }

    /**
     * Return installed, standard Theme extensions keyed for layout editing.
     *
     * @return array<string, Extension>
     */
    public function available(): array
    {
        return Extension::query()->where('extension', 'Theme')->orderBy('id')->get()->filter(function (Extension $extension): bool {
            return $this->manifest->read($extension->namespace) !== null;
        })->mapWithKeys(fn (Extension $extension): array => [$this->key($extension) => $extension])->all();
    }

    /**
     * Return the stable key of the selected website Theme.
     *
     * @return string|null
     */
    public function activeKey(): ?string
    {
        $theme = $this->active();

        return $theme === null ? null : $this->key($theme);
    }

    /**
     * Resolve the enabled theme, preferring the saved choice for legacy installations.
     *
     * @return Extension|null
     */
    public function active(): ?Extension
    {
        $enabled = array_filter($this->available(), fn (Extension $theme): bool => app(Runtime::class)->active($theme->namespace));
        $legacyKey = Setting::get('jobic_site_active_theme');

        return $enabled[is_string($legacyKey) ? $legacyKey : ''] ?? (reset($enabled) ?: null);
    }

    /**
     * Read the theme settings from its enabled instance.
     *
     * @param Extension|null $theme
     *
     * @return array<string, mixed>|null
     */
    public function options(?Extension $theme): ?array
    {
        $instance = $theme?->plugins()->where('status', true)->oldest('id')->first();

        return $instance === null ? null : ($instance->fields?->getArrayCopy() ?? []);
    }

    /**
     * Render navigation using the active theme's enabled instance settings.
     *
     * @param Extension|null $theme
     * @param array<string, mixed>|null $options
     *
     * @return string|null
     */
    public function headerNavigation(?Extension $theme, ?array $options): ?string
    {
        if ($theme === null || $options === null || ! is_subclass_of($theme->namespace, ThemeHeaderNavigation::class)) {
            return null;
        }

        return app($theme->namespace)->headerNavigation($options);
    }

    /**
     * Resolve the optional homepage Blade template owned by the selected theme.
     *
     * @param Extension|null $theme
     *
     * @return string|null
     */
    public function homepageView(?Extension $theme): ?string
    {
        if ($theme === null) {
            return null;
        }

        $root = dirname((new ReflectionClass($theme->namespace))->getFileName());
        $path = realpath($root.'/resources/views/home.blade.php');

        return $path !== false && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_file($path) ? $path : null;
    }

    /**
     * Resolve shared navigation, header and footer for an interior public page.
     *
     * @param Extension|null $theme
     *
     * @return array{headerNavigation: string|null, themeOptions: array<string, mixed>, themeHeader: string|null, themeFooter: string|null, bodyClass: string}
     */
    public function pageChrome(?Extension $theme = null): array
    {
        $theme ??= $this->active();
        $options = $this->options($theme) ?? [];
        $homepage = $this->homepageView($theme);
        $directory = $homepage ? dirname($homepage) : null;

        return [
            'headerNavigation' => $this->headerNavigation($theme, $options),
            'themeOptions' => $options,
            'themeHeader' => $directory && is_file($directory.'/header.blade.php') ? $directory.'/header.blade.php' : null,
            'themeFooter' => $directory && is_file($directory.'/footer.blade.php') ? $directory.'/footer.blade.php' : null,
            'bodyClass' => $theme?->namespace === \App\Extensions\Theme\Rozaneh\Rozaneh::class ? 'site-home rozaneh-home' : 'site-home',
        ];
    }

    /**
     * Return menu displays declared by the selected Theme with a matching Blade file.
     *
     * @return array<string, array{label: string, path: string}>
     */
    public function menuViews(): array
    {
        $theme = $this->active();
        if ($theme === null) {
            return [];
        }

        $declared = $this->manifest->read($theme->namespace)['menu_views'] ?? [];
        $entry = (new ReflectionClass($theme->namespace))->getFileName();
        $root = realpath(dirname((string) $entry));
        $directory = $root === false ? false : realpath($root.'/resources/views/menus');
        if ($directory === false || ! str_starts_with($directory, $root.DIRECTORY_SEPARATOR)) {
            return [];
        }

        $views = [];
        foreach ($declared as $key => $label) {
            $path = realpath($directory.DIRECTORY_SEPARATOR.$key.'.blade.php');
            if ($path !== false && dirname($path) === $directory && is_file($path)) {
                $views[$key] = ['label' => trans($label), 'path' => $path];
            }
        }

        return $views;
    }

}
