<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Facades\Hooks;
use Illuminate\Database\Seeder;
use JobMetric\Post\Models\Post;
use JobMetric\Taxonomy\Models\Taxonomy;

/** Populate the main navigation with public CMS destinations. */
final class DemoMenusSeeder extends Seeder
{
    public function run(bool $digitalProfile = false): void
    {
        $taxonomies = app(DemoTaxonomiesSeeder::class);
        $menu = $taxonomies->ensure('menu', 'main-menu', $digitalProfile ? 'منوی اصلی' : 'منوی نمونه',
            $digitalProfile ? null : 'Sample menu');

        // The same registration hook is used after a menu is created in the admin UI.
        Hooks::action('jobic.taxonomies.persisted', ['type' => 'menu', 'record' => $menu]);

        $type = 'menu_'.$menu->id;
        $home = $taxonomies->ensure($type, 'menu-home', 'خانه', 'Home');
        if (! $home->metas()->where('key', 'menu_link_driver')->exists()) {
            $home->storeMetadata('menu_link_driver', 'site-page');
            $home->storeMetadata('menu_link_data', ['menu_link_site_page' => 'home']);
        }
        $this->ensureBlogLink($menu);

        foreach (['about-page' => ['درباره ما', 'About us'], 'contact-page' => ['تماس با ما', 'Contact us']] as $key => [$fa, $en]) {
            $post = Post::query()->where('type', 'page')->whereHas('metas', fn ($meta) => $meta
                ->where('key', DemoPostsSeeder::MARKER)->where('value', $key))->first();
            if ($post === null) {
                continue;
            }

            $item = $taxonomies->ensure($type, 'menu-'.$key, $fa, $digitalProfile ? null : $en);
            if (! $item->metas()->where('key', 'menu_link_driver')->exists()) {
                $item->storeMetadata('menu_link_driver', 'post.page');
                $item->storeMetadata('menu_link_data', ['menu_link_post_id' => (int) $post->id]);
            }
        }
    }

    /** Add the blog's fixed-page destination to the supplied main menu. */
    public function ensureBlogLink(Taxonomy $menu): void
    {
        $item = app(DemoTaxonomiesSeeder::class)->ensure('menu_'.$menu->id, 'menu-blog', 'وبلاگ', 'Blog');
        if (! $item->metas()->where('key', 'menu_link_driver')->exists()) {
            $item->storeMetadata('menu_link_driver', 'site-page');
            $item->storeMetadata('menu_link_data', ['menu_link_site_page' => 'blog']);
        }
    }
}
