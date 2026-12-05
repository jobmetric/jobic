<?php

declare(strict_types=1);

namespace App\MenuLinks;

use App\Contracts\MenuLinkDriver;
use App\Facades\Hooks;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use JobMetric\Form\FormBuilder;

/** Link menu items to explicitly registered public website pages. */
final class SitePageLinkDriver implements MenuLinkDriver
{
    /**
     * Identify the fixed-page destination driver.
     *
     * @return string
     */
    public function key(): string
    {
        return 'site-page';
    }

    /**
     * Return the localized destination category.
     *
     * @return string
     */
    public function label(): string
    {
        return __('taxonomies.link_site_pages');
    }

    /**
     * Leave field rendering to the shared website-page select.
     *
     * @return FormBuilder
     */
    public function form(): FormBuilder
    {
        return new FormBuilder;
    }

    /**
     * Accept only keys currently offered by the public page registry.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['menu_link_site_page' => ['bail', 'required', 'string', Rule::in(array_keys($this->pages()))]];
    }

    /**
     * Generate a URL from a trusted route definition in the visitor's locale.
     *
     * @param array<string, mixed> $data
     * @param string $locale
     *
     * @return string|null
     */
    public function resolve(array $data, string $locale): ?string
    {
        $key = $data['menu_link_site_page'] ?? null;
        $page = is_string($key) ? ($this->pages($locale)[$key] ?? null) : null;

        return $page ? route($page['route']) : null;
    }

    /**
     * Collect registered named GET routes that can be linked without parameters.
     *
     * @param string|null $locale
     *
     * @return array<string, array{label: string, route: string}>
     */
    public function pages(?string $locale = null): array
    {
        $pages = Hooks::filter('jobic.menus.site.pages', [
            'home' => ['label' => 'taxonomies.link_site_home', 'route' => 'home'],
            'blog' => ['label' => 'site.blog.title', 'route' => 'site.blog'],
            'privacy' => ['label' => 'taxonomies.link_site_privacy', 'route' => 'legal.privacy'],
            'cookies' => ['label' => 'taxonomies.link_site_cookies', 'route' => 'legal.cookies'],
        ], ['locale' => $locale ?? app()->getLocale()]);

        return array_filter($pages, static function (mixed $page, mixed $key): bool {
            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9._-]*$/D', $key)
                || ! is_array($page) || ! is_string($page['label'] ?? null)
                || ! is_string($page['route'] ?? null)) {
                return false;
            }

            $route = Route::getRoutes()->getByName($page['route']);

            return $route !== null && in_array('GET', $route->methods(), true)
                && $route->parameterNames() === [];
        }, ARRAY_FILTER_USE_BOTH);
    }
}
