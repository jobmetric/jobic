<?php

use App\Extensions\Module\JobicMenu\JobicMenu;
use App\Extensions\Theme\Rozaneh\Rozaneh;
use App\Support\TaxonomyPresentation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use JobMetric\Extension\Models\Extension;
use JobMetric\Taxonomy\Models\Taxonomy;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $theme = Extension::whereNamespace(Rozaneh::class)->first();
            $module = Extension::whereNamespace(JobicMenu::class)->first();
            if ($theme === null || $module === null) {
                return;
            }

            foreach ($theme->plugins()->lockForUpdate()->get() as $settings) {
                $fields = $settings->fields?->getArrayCopy() ?? [];
                if (! array_key_exists('main_menu_id', $fields)) {
                    continue;
                }

                $selected = $module->plugins()->where('status', true)->find((int) ($fields['main_menu_plugin_id'] ?? 0));
                $menu = Taxonomy::query()->where('type', 'menu')->with('translations')->find((int) $fields['main_menu_id']);
                if ($selected === null && $menu !== null) {
                    $selected = $module->plugins()->create([
                        'name' => TaxonomyPresentation::name($menu),
                        'status' => true,
                        'fields' => ['menu_id' => $menu->id],
                    ]);
                    $fields['main_menu_plugin_id'] = $selected->id;
                }

                unset($fields['main_menu_id']);
                $settings->update(['fields' => $fields]);
            }
        });
    }

    public function down(): void
    {
        // Keep the selected instance and preserve any edits made to it since the upgrade.
    }
};
