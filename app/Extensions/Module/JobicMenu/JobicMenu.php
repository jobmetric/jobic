<?php

declare(strict_types=1);

namespace App\Extensions\Module\JobicMenu;

use App\Support\Layouts\SiteThemes;
use App\Support\MenuLinks\WebsiteMenus;
use Illuminate\Support\Facades\View;
use App\Support\Extensions\JsonModule;
use JobMetric\Extension\Kernel\ExtensionCore;

/**
 * Display an independently selected menu in a public layout position.
 */
final class JobicMenu extends JsonModule
{
    /**
     * Register the module with the extension runtime.
     *
     * @param ExtensionCore $extension
     *
     * @return void
     */
    public function configuration(ExtensionCore $extension): void {}

    /**
     * Render the selected menu and its active branches in their saved order.
     *
     * @param array<string, mixed> $options
     *
     * @return string|null
     * @throws \JsonException
     * @throws \InvalidArgumentException
     */
    public function handle(array $options = []): ?string
    {
        $data = $this->navigation($options);
        if ($data === null) {
            return null;
        }

        $path = app(SiteThemes::class)->menuViews()[$data['display']]['path'] ?? null;

        return ($path === null ? view('site.modules.menu', $data) : View::file($path, $data))->render();
    }

    /**
     * Resolve the selected menu and display settings for a theme navigation slot.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>|null
     * @throws \JsonException
     * @throws \InvalidArgumentException
     */
    public function navigation(array $options): ?array
    {
        $options = $this->settings($options);
        $depth = match ((string) ($options['depth'])) {
            '1' => 1,
            '2' => 2,
            '3' => 3,
            default => null,
        };

        $menu = app(WebsiteMenus::class)->navigation((int) ($options['menu_id'] ?? 0), $depth);
        if ($menu === null) {
            return null;
        }

        return $menu + [
            'vertical' => ($options['orientation']) === 'vertical',
            'alignment' => match ($options['alignment']) {
                'center' => 'center',
                'end' => 'end',
                default => 'start',
            },
            'showTitle' => ($options['show_title']) === 'show',
            'display' => (string) ($options['menu_view'] ?? ''),
            'density' => $options['density'],
            'indicators' => (string) $options['indicators'] === '1',
            'trigger' => $options['submenu_trigger'],
        ];
    }
}
