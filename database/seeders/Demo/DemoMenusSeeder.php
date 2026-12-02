<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Facades\Hooks;
use Illuminate\Database\Seeder;

/** Show menu containers and nested menu items without fake public destinations. */
final class DemoMenusSeeder extends Seeder
{
    public function run(): void
    {
        $taxonomies = app(DemoTaxonomiesSeeder::class);
        $menu = $taxonomies->ensure('menu', 'main-menu', 'منوی نمونه', 'Sample menu');

        // The same registration hook is used after a menu is created in the admin UI.
        Hooks::action('jobic.taxonomies.persisted', ['type' => 'menu', 'record' => $menu]);

        $parent = $taxonomies->ensure('menu_'.$menu->id, 'menu-home', 'خانه', 'Home');
        $privacy = $taxonomies->ensure('menu_'.$menu->id, 'menu-about', 'حریم خصوصی', 'Privacy',
            parentId: (int) $parent->id);
        foreach ([[$parent, 'home'], [$privacy, 'legal.privacy']] as [$item, $route]) {
            if (! $item->hasMetaKey('menu_link_driver')) {
                $item->storeMetadata('menu_link_driver', 'external');
                $item->storeMetadata('menu_link_data', ['menu_link_url' => route($route)]);
            }
        }
    }
}
