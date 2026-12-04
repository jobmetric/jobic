<?php

declare(strict_types=1);

namespace App\Application\Drivers;

use App\Contracts\ApplicationDriver;
use App\Contracts\SearchableMenuLinkDriver;
use App\MenuLinks\SitePageLinkDriver;
use App\Facades\Hooks;
use App\MenuLinks\ExternalUrlLinkDriver;
use App\MenuLinks\NoneLinkDriver;
use App\MenuLinks\SeparatorLinkDriver;
use App\Support\MenuLinks\MenuLinkRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Validation\Rule;
use JobMetric\Taxonomy\Models\Taxonomy;

/** Register built-in menu destinations and inject their form through a taxonomy hook. */
final class MenuLinksDriver implements ApplicationDriver
{
    /**
     * Register the destination or bind its shared registry.
     *
     * @param Application $app
     *
     * @return void
     */
    public function register(Application $app): void
    {
        $app->singleton(MenuLinkRegistry::class);
    }

    /**
     * Connect menu destinations to the taxonomy form.
     *
     * @param Application $app
     *
     * @return void
     */
    public function boot(Application $app): void
    {
        $registry = $app->make(MenuLinkRegistry::class);

        $registry->register(new NoneLinkDriver)
            ->register(new ExternalUrlLinkDriver)
              ->register(new SeparatorLinkDriver)
              ->register(new SitePageLinkDriver);

        Hooks::addFilter('jobic.taxonomies.validation.rules', function (array $rules, array $context) use ($registry): array {
            $type = (string) ($context['type'] ?? '');

            if (preg_match('/^menu_\d+$/', $type) !== 1) {
                return $rules;
            }

            $driverKey = $context['driver'] ?? 'none';
            $rules['menu_link_driver'] = [
                'sometimes',
                'string',
                Rule::in(array_keys($registry->all())),
            ];

            if ($registry->has($driverKey)) {
                  $rules += $registry->get($driverKey)->rules();
            }

            return $rules;
        });

        Hooks::addFilter('jobic.taxonomies.history.snapshot', function (array $state, array $context): array {
            if (preg_match('/^menu_\d+$/', (string) ($context['type'] ?? '')) !== 1) {
                return $state;
            }

            $record = $context['record'] ?? null;
            if (! $record instanceof Taxonomy) {
                return $state;
            }

            $driver = $record->metas()
                ->where('key', 'menu_link_driver')
                ->value('value');

            $linkData = $record->metas()
                ->where('key', 'menu_link_data')
                ->first();

            $data = $linkData?->is_json ? json_decode((string) $linkData->value, true) : [];
            $state['link'] = $driver ? [
                'driver' => $driver,
                  'data'   => in_array($driver, ['external', 'site-page'], true) || str_starts_with($driver, 'post.')
                      ? array_intersect_key((array) $data, array_flip(['menu_link_url', 'menu_link_post_id', 'menu_link_site_page']))
                      : [],
            ] : null;

            return $state;
        });

        Hooks::addFilter('jobic.taxonomies.driver.fields', function (string $html, array $context) use ($registry): string {
            if (preg_match('/^menu_\d+$/', (string) ($context['type'] ?? '')) !== 1) {
                return $html;
            }

            $driver = (string) ($context['driver'] ?? '');
            if (! $registry->has($driver)) {
                return $html;
            }
            $definition = $registry->get($driver);
            abort_if($definition instanceof SearchableMenuLinkDriver && ! $definition->selectable(), 403);

            return view('taxonomies.partials.menu-link-fields', [
                'type' => $context['type'],
                'registry' => $registry,
                'driver'   => $driver,
                'values'   => [],
            ])->render();
        });


        Hooks::addAction('jobic.admin.taxonomies.form.main.after', function (array $context) use ($registry): string {
            if (preg_match('/^menu_\d+$/', (string) ($context['type'] ?? '')) !== 1) {
                return '';
            }

            $record = filled($context['id'] ?? null) ? Taxonomy::query()
                ->find($context['id']) : null;

            $driver = (string) ($record?->metas()
                ->where('key', 'menu_link_driver')
                ->value('value') ?: 'none');

            $raw = $record?->metas()
                ->where('key', 'menu_link_data')
                ->first();

            $values = $raw?->is_json ? json_decode((string) $raw->value, true) : [];
            $values = is_array($values) ? $values : [];

            return view('taxonomies.partials.menu-link', compact('registry', 'driver', 'values') + $context)->render();
        });
    }
}
