<?php

declare(strict_types=1);

namespace Tests\Feature\Site;

use App\Extensions\Module\JobicTaxonomyList\JobicTaxonomyList;
use App\Facades\Hooks;
use App\Models\User;
use App\Services\Posts\Posts;
use App\Services\Site\Sitemap;
use App\Support\Extensions\Runtime;
use Database\Seeders\Demo\DemoTaxonomiesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use JobMetric\Post\Models\Post;
use JobMetric\Taxonomy\Models\Taxonomy;
use SimpleXMLElement;
use Tests\TestCase;

final class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_static_links_and_stylesheet_use_the_public_site_address(): void
    {
        config(['app.locale' => 'en', 'app.url' => 'https://site.example']);
        $index = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->assertStringContainsString('<?xml-stylesheet type="text/xsl" href="/sitemap.xsl"?>', $index->getContent());
        $this->assertXmlStringEqualsXmlString(
            '<?xml-stylesheet type="text/xsl" href="/sitemap.xsl"?>'
                .'<sitemapindex xmlns="'.Sitemap::XML_NAMESPACE.'"><sitemap><loc>https://site.example/sitemap-static.xml</loc></sitemap></sitemapindex>',
            $index->getContent(),
        );
        $this->assertSame(['https://site.example/sitemap-static.xml'], $this->locations($index->getContent(), 'sitemap'));
        $fixedXml = new SimpleXMLElement($this->get('/sitemap-static.xml')->assertOk()->getContent());
        $this->assertSame('urlset', $fixedXml->getName());
        $this->assertSame(Sitemap::XML_NAMESPACE, $fixedXml->getDocNamespaces()['']);
        foreach ($fixedXml->url as $entry) {
            $this->assertSame(['loc'], array_keys((array) $entry));
        }
        $fixed = $this->locations($fixedXml->asXML());
        $this->assertSame(['https://site.example/', 'https://site.example/blog'], array_slice($fixed, 0, 2));
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://site.example/sitemap.xml', false);
        $this->get('/sitemap')->assertOk()->assertSeeInOrder(['Static pages', 'Home', 'Blog']);
        $this->get('/sitemap/static/1')->assertOk()->assertSee('https://site.example/blog');
        $xsl = $this->get('/sitemap.xsl')->assertOk()->getContent();
        $this->assertSame('stylesheet', (new SimpleXMLElement($xsl))->getName());
        $this->get('/sitemap-static-1.xml')->assertNotFound();
        $this->get('/sitemap-post-post-0.xml')->assertNotFound();
        $this->get('/sitemap-unknown-1.xml')->assertNotFound();

        config(['app.locale' => 'fa']);
        $this->get('/sitemap')->assertOk()->assertSee('lang="en" dir="ltr"', false)
            ->assertSeeInOrder(['sitemap-static.xml', 'sitemap-label">Static pages'], false);
        $this->get('/sitemap.xsl')->assertOk()->assertSee('lang="en" dir="ltr"', false)
            ->assertSee('Search URLs');
    }

    public function test_post_and_taxonomy_sources_split_after_500_and_track_current_public_content(): void
    {
        config(['app.locale' => 'en', 'app.url' => 'https://site.example']);
        if (! Route::has('jobic.taxonomy-list.archive')) {
            require app_path('Extensions/Module/JobicTaxonomyList/routes/route.php');
            Route::getRoutes()->refreshNameLookups();
        }
        $archiveActive = true;
        $this->partialMock(Runtime::class, function ($runtime) use (&$archiveActive): void {
            $runtime->shouldReceive('active')->with(JobicTaxonomyList::class)
                ->andReturnUsing(function () use (&$archiveActive): bool {
                    return $archiveActive;
                });
        });
        $actor = User::factory()->create();
        $posts = app(Posts::class);
        $terms = app(DemoTaxonomiesSeeder::class);
        for ($number = 1; $number <= 501; $number++) {
            if ($number === 501) {
                $this->get('/sitemap.xml')->assertDontSee('sitemap-post-post-2.xml')->assertDontSee('sitemap-taxonomy-category-2.xml');
            }
            $this->assertTrue($posts->save('post', [
                'status' => 'publish', 'slug' => 'story-'.$number,
                'translation' => ['en' => ['title' => 'Story '.$number]],
            ], null, $actor)->ok);
            $terms->ensure('category', 'topic-'.$number, 'Topic '.$number, 'Topic '.$number, 'topic-'.$number);
        }

        $this->get('/sitemap.xml')->assertSeeInOrder([
            'sitemap-static.xml', 'sitemap-post-post-1.xml', 'sitemap-post-post-2.xml',
            'sitemap-taxonomy-category-1.xml', 'sitemap-taxonomy-category-2.xml',
        ]);
        foreach (['post-post' => 'blog/story-', 'taxonomy-category' => 'topics/category/topic-'] as $source => $prefix) {
            $first = $this->locations($this->get('/sitemap-'.$source.'-1.xml')->assertOk()->getContent());
            $second = $this->locations($this->get('/sitemap-'.$source.'-2.xml')->assertOk()->getContent());
            $expected = array_map(fn ($n) => 'https://site.example/'.$prefix.$n, range(1, 501));
            $this->assertCount(500, $first);
            $this->assertSame($expected, array_merge($first, $second));
            $this->get('/sitemap-'.$source.'-3.xml')->assertNotFound();
        }

        $last = Post::query()->whereHas('slugRecord', fn ($record) => $record->where('slug', 'story-501'))->sole();
        $this->assertTrue($last->dispatchSlug('renamed-story')['ok']);
        $this->get('/sitemap-post-post-2.xml')->assertOk()->assertSee('blog/renamed-story')->assertDontSee('blog/story-501');
        $this->get('/blog/story-501')->assertMovedPermanently();
        $last->refresh()->password = 'private';
        $last->save();
        $this->get('/sitemap-post-post-2.xml')->assertNotFound();
        $term = Taxonomy::query()->whereHas('slugRecord', fn ($record) => $record->where('slug', 'topic-501'))->sole();
        $term->update(['status' => false]);
        $this->get('/sitemap-taxonomy-category-2.xml')->assertNotFound();
        $archiveActive = false;
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('sitemap-taxonomy-category');
        $this->get('/sitemap-taxonomy-category-1.xml')->assertNotFound();
    }

    public function test_only_live_entries_in_the_anonymous_site_language_are_listed(): void
    {
        config(['app.locale' => 'en', 'app.url' => 'https://site.example']);
        $actor = User::factory()->create();
        foreach ([
            ['draft', 'draft', 'en'],
            ['translated-only', 'publish', 'fa'],
            ['scheduled', 'publish', 'en'],
            ['withdrawn', 'publish', 'en'],
            ['deleted', 'publish', 'en'],
            ['public', 'publish', 'en'],
        ] as [$slug, $status, $locale]) {
            $this->assertTrue(app(Posts::class)->save('post', [
                'status' => $status, 'slug' => $slug,
                'translation' => [$locale => ['title' => 'Story '.$slug]],
            ], null, $actor)->ok);
        }
        $posts = Post::query()->with('slugRecord')->get()->keyBy('slug');
        $posts['scheduled']->publicationStreams()->where('locale', '*')->update(['published_at' => now()->addDay()]);
        $posts['withdrawn']->update(['status' => 'disabled']);
        $posts['deleted']->delete();

        $response = $this->withSession(['site_locale' => 'fa'])->get('/sitemap-post-post-1.xml')->assertOk();
        $this->assertSame(['https://site.example/blog/public'], $this->locations($response->getContent()));
    }

    public function test_hooks_extend_the_index_entries_and_html_with_isolated_failures(): void
    {
        config(['app.locale' => 'en', 'app.url' => 'https://site.example']);
        Route::get('public-help', fn () => 'Help')->name('extension.help');
        Route::getRoutes()->refreshNameLookups();
        Hooks::addFilter('jobic.sitemap.static.pages', function ($pages, $context) {
            $this->assertSame(['locale' => 'en'], $context);

            return $pages + ['help' => ['route' => 'extension.help', 'label' => 'Help']];
        }, 5);
        Hooks::addFilter('jobic.sitemap.static.pages', function ($pages) {
            $this->assertArrayHasKey('help', $pages);

            return $pages + ['missing' => ['route' => 'missing.route', 'label' => 'Invalid']];
        }, 20);
        Hooks::addFilter('jobic.sitemap.index.sources', fn ($sources) => $sources + [
            'acme-items' => [
                'label' => 'Acme items',
                'count' => fn () => 501,
                'page' => fn ($offset, $limit) => array_map(
                    fn ($id) => ['id' => $id, 'loc' => 'https://site.example/items/'.$id],
                    range($offset + 1, min($offset + $limit, 501)),
                ),
            ],
            'acme-unavailable' => [
                'label' => 'Unavailable',
                'count' => fn () => 1,
                'page' => fn () => throw new \RuntimeException('Source unavailable'),
            ],
        ]);
        Hooks::addFilter('jobic.sitemap.entries.metadata', function ($metadata, $context) {
            if ($context['source'] !== 'acme-items') {
                return $metadata;
            }
            $this->assertSame(['source', 'page', 'id', 'locale'], array_keys($context));
            if ($context['page'] === 1) {
                throw new \RuntimeException('Metadata unavailable');
            }

            return [
                'lastmod' => new \DateTimeImmutable('2026-09-01T12:00:00Z'),
                'images' => ['https://site.example/photo.jpg', 'https://elsewhere.example/photo.jpg'],
                'alternates' => ['fr' => 'https://site.example/fr/items/501'],
                'loc' => 'https://elsewhere.example/invalid',
            ];
        });
        $this->app['view']->addLocation(__DIR__.'/views');
        Hooks::addView('jobic.sitemap.view.header.after', 'sitemap-fixture');
        Hooks::addView('jobic.sitemap.view.list.after', 'sitemap-fixture');

        $this->get('/sitemap.xml')->assertOk()->assertSee('sitemap-acme-items-2.xml')->assertDontSee('data-extension-slot');
        $this->get('/sitemap-static.xml')->assertOk()->assertSee('https://site.example/public-help')->assertDontSee('missing.route');
        // The source stays readable when its metadata callback fails.
        $this->assertCount(500, $this->locations($this->get('/sitemap-acme-items-1.xml')->assertOk()->getContent()));
        $this->get('/sitemap-acme-items-2.xml')->assertOk()->assertSee('https://site.example/items/501')
            ->assertSee('2026-09-01T12:00:00+00:00')->assertSee('image:image', false)
            ->assertSee('hreflang="fr"', false)->assertDontSee('elsewhere.example');
        $this->get('/sitemap-acme-unavailable-1.xml')->assertServiceUnavailable();
        $html = $this->get('/sitemap/acme-items/2')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'data-extension-slot="acme-items"'));
    }

    /** @return list<string> */
    private function locations(string $xml, string $element = 'url'): array
    {
        $document = new SimpleXMLElement($xml);
        $document->registerXPathNamespace('s', Sitemap::XML_NAMESPACE);

        return array_map('strval', $document->xpath('/*/s:'.$element.'/s:loc'));
    }
}
