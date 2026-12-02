<?php
declare(strict_types=1);

namespace App\Extensions\Theme\Rozaneh;

use App\Contracts\ThemeHeaderNavigation;
use App\Extensions\Module\JobicMenu\JobicMenu;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;
use JobMetric\CustomField\CustomFieldBuilder;
use JobMetric\Extension\Contracts\AbstractExtension;
use App\Support\Extensions\Runtime;
use JobMetric\Extension\Kernel\ExtensionCore;
use JobMetric\Extension\Models\Extension;
use JobMetric\Extension\Models\Plugin;
use JobMetric\Form\FormBuilder;
use JobMetric\Form\Tab\TabBuilder;

/** Register a bundled website theme extension. */
final class Rozaneh extends AbstractExtension implements ThemeHeaderNavigation
{
    /**
     * Configure the bundled extension.
     *
     * @param ExtensionCore $extension
     *
     * @return void
     */
    public function configuration(ExtensionCore $extension): void {}

    /**
     * Let administrators configure the theme's header navigation and language switcher.
     *
     * @return FormBuilder
     */
    public function form(): FormBuilder
    {
        return (new FormBuilder)->tab(function (TabBuilder $tab): void {
            $tab->id('navigation')->label('site.header_settings')
                ->customField(function (CustomFieldBuilder $field): void {
                    $module = Extension::whereNamespace(JobicMenu::class)->first();
                    $options = $module?->plugins()->where('status', true)->orderBy('name')->get()
                        ->map(fn (Plugin $instance): array => ['label' => $instance->name, 'value' => (string) $instance->id])->all() ?? [];
                    $field::select()->name('main_menu_plugin_id')->label('site.header_menu')
                        ->options($options)
                        ->validation(['nullable', 'integer', Rule::exists(Plugin::class, 'id')
                            ->where('extension_id', $module?->id ?? 0)->where('status', true)]);
                })
                ->customField(function (CustomFieldBuilder $field): void {
                    $field::select()->name('show_language_switcher')->label('site.show_language_switcher')
                        ->options([
                            ['label' => trans('extensions.active'), 'value' => '1', 'selected' => true],
                            ['label' => trans('extensions.inactive'), 'value' => '0'],
                        ])
                        ->value('1')
                        ->validation(['sometimes', 'required', Rule::in(['0', '1'])]);
                });
        });
    }

    /**
     * Render the menu from the selected enabled module instance.
     *
     * @param array<string, mixed> $options
     *
     * @return string|null
     * @throws \Throwable
     */
    public function headerNavigation(array $options): ?string
    {
        $instanceId = (int) ($options['main_menu_plugin_id'] ?? 0);
        if ($instanceId > 0 && app(Runtime::class)->active(JobicMenu::class)) {
            $instance = Plugin::query()->whereHas('extension', fn ($query) => $query->where('namespace', JobicMenu::class))
                ->where('status', true)->find($instanceId);
            $navigation = $instance ? app(JobicMenu::class)->navigation($instance->fields?->getArrayCopy() ?? []) : null;
            if ($navigation !== null) {
                return View::file(__DIR__.'/resources/views/header-menu.blade.php', $navigation)->render();
            }
        }

        return null;
    }

    /**
     * Render the starter theme content.
     *
     * @param array<string, mixed> $options
     *
     * @return string|null
     */
    public function handle(array $options = []): ?string
    {
        return null;
    }
}
