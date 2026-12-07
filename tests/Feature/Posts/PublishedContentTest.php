<?php

declare(strict_types=1);

namespace Tests\Feature\Posts;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Support\PublicContentUrl;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Services\PostLifecycle;
use JobMetric\Post\Facades\PostTypeRegistry;
use Tests\TestCase;

/** Ensure public delivery never exposes drafts or another language. */
class PublishedContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_pages_are_bilingual_published_and_safe_to_seed_again(): void
    {
        $user = User::factory()->create();
        (new \Database\Seeders\SamplePagesSeeder)->run($user);
        $pages = Post::query()->where('type', 'page')->get()->keyBy('slug');
        $this->assertCount(2, $pages);
        foreach ([
            'about-us' => ['en' => 'About us', 'fa' => 'درباره ما'],
            'contact-us' => ['en' => 'Contact us', 'fa' => 'تماس با ما'],
        ] as $slug => $titles) {
            $page = $pages[$slug];
            $driver = app(\App\Support\MenuLinks\MenuLinkRegistry::class)->get('post.page');
            foreach ($titles as $locale => $title) {
                $this->assertSame(url($slug), $driver->resolve(['menu_link_post_id' => $page->id], $locale));
                $this->withSession(['site_locale' => $locale])->get('/'.$slug)->assertOk()->assertSee($title);
            }
            $legacySlug = $slug === 'about-us' ? 'jobic-demo-about' : 'jobic-demo-contact';
            $this->get('/content/page/'.$page->id.'/'.$legacySlug)->assertMovedPermanently()->assertRedirect('/'.$slug);
        }

        $pages['about-us']->setTranslation('en', 'title', 'Edited by the site owner');
        (new \Database\Seeders\SamplePagesSeeder)->run($user);
        $this->assertSame('Edited by the site owner', $pages['about-us']->fresh()->getTranslation('title', 'en'));
        $this->assertSame(2, Post::query()->where('type', 'page')->count());
    }

    public function test_jobic_form_projects_editor_document_and_translation_into_live_api(): void
    {
        $this->actingAs(User::factory()->create());
        $created = $this->postJson(route('admin.posts.store', ['type' => 'post']).'?locale=en', [
            'status' => 'publish', 'slug' => 'public-story',
            'translation' => ['en' => ['title' => 'Public story', 'content' => json_encode([
                'blocks' => [['id' => 'intro', 'type' => 'paragraph', 'data' => ['text' => 'Public body']]],
            ])]],
        ])->assertOk();
        $post = Post::findOrFail((int) $created->json('data.id'));

        $this->getJson(route('api.content.show', ['type' => 'post', 'post' => $post->id]).'?locale=en')
            ->assertOk()->assertJsonPath('data.content.title', 'Public story')
            ->assertJsonPath('data.content.content.blocks.0.data.text', 'Public body');
        $this->assertNull($post->getTranslation('content', 'en'));

        $driver = app(\App\Support\MenuLinks\MenuLinkRegistry::class)->get('post.post');
        $destination = $driver->resolve(['menu_link_post_id' => $post->id], 'en');
        $this->assertStringEndsWith('/blog/public-story', $destination);
        $this->assertSame(url('/blog/public-story'), $destination);
        $this->get('/content/post/'.$post->id.'/blog/public-story')->assertMovedPermanently()->assertRedirect($destination);
        $this->withSession(['site_locale' => 'en'])->get($destination)
            ->assertOk()->assertSee('Public story')->assertSee('Public body')
            ->assertSee('class="story-breadcrumb"', false)
            ->assertSee('1 min read')
            ->assertSee('By '.auth()->user()->name)
            ->assertSee('<time datetime="', false)
            ->assertSee(\App\Support\LocalizedDate::format($post->published_at, withTime: false, locale: 'en'));

        $post->password = 'secret';
        $post->save();
        $this->assertNull($driver->resolve(['menu_link_post_id' => $post->id], 'en'));
        $this->get($destination)->assertNotFound();
    }

    public function test_article_topics_and_related_cards_only_show_public_matching_content(): void
    {
        $terms = app(\Database\Seeders\Demo\DemoTaxonomiesSeeder::class);
        $topic = $terms->ensure('category', 'article-topic', 'Topic', 'Topic', 'article-topic');
        $actor = User::factory()->create();
        foreach ([
            ['main-story', 'Main story', 'publish', [$topic->id]],
            ['matching-story', 'Matching story', 'publish', [$topic->id]],
            ['hidden-story', 'Hidden draft', 'draft', [$topic->id]],
            ['private-story', 'Private story', 'publish', [$topic->id]],
            ['unrelated-story', 'Unrelated story', 'publish', []],
        ] as [$slug, $title, $status, $topics]) {
            $this->assertTrue(app(\App\Services\Posts\Posts::class)->save('post', [
                'status' => $status,
                'slug' => $slug,
                'translation' => ['en' => ['title' => $title]],
                'taxonomies' => ['categories' => $topics],
            ], null, $actor)->ok);
        }
        $private = Post::query()->whereHas('slugRecord', fn ($slug) => $slug->where('slug', 'private-story'))->sole();
        $private->password = 'secret';
        $private->save();

        $this->withSession(['site_locale' => 'en'])->get('/blog/main-story')->assertOk()
            ->assertSee('class="story-sidebar"', false)->assertSee('/blog?category=article-topic#latest-articles')
            ->assertSee('Related articles')->assertSee('/blog/matching-story')
            ->assertDontSee('Hidden draft')->assertDontSee('Private story')->assertDontSee('Unrelated story');
    }

    public function test_previous_public_urls_redirect_directly_to_the_current_published_url(): void
    {
        $this->actingAs(User::factory()->create())->withSession(['site_locale' => 'en']);

        foreach (['post', 'page'] as $type) {
            $firstSlug = $type === 'page' ? 'about-us' : 'first-post';
            $created = $this->postJson(route('admin.posts.store', ['type' => $type]).'?locale=en', [
                'status' => 'publish', 'slug' => $firstSlug,
                'translation' => ['en' => ['title' => 'Public '.$type]],
            ])->assertOk();
            $id = (int) $created->json('data.id');
            $oldUrl = PublicContentUrl::for(Post::findOrFail($id));
            $this->get($oldUrl)->assertOk();

            $edit = $created;
            foreach (['second-', 'current-'] as $prefix) {
                $edit = $this->putJson(route('admin.posts.update', ['type' => $type, 'post' => $id]).'?locale=en', [
                    'status' => 'publish', 'slug' => $prefix.$type, '_version' => $edit->json('data.version'),
                    '_edit_lock' => $edit->json('data.edit_lock'),
                    'translation' => ['en' => ['title' => 'Public '.$type]],
                ])->assertOk();
            }

            $post = Post::findOrFail($id);
            $currentUrl = PublicContentUrl::for($post);
            $this->assertCount(3, $post->urlHistory());
            $this->get($oldUrl.'?ref=archive')->assertMovedPermanently()->assertRedirect($currentUrl.'?ref=archive');
            $this->get('/content/'.$type.'/'.$id.'/'.($type === 'post' ? 'blog/' : '').'second-'.$type)
                ->assertMovedPermanently()->assertRedirect($currentUrl);
            $this->get('/content/'.$type.'/'.$id.'/unknown')->assertNotFound();
            $this->get($currentUrl)->assertOk()->assertSee('Public '.$type);
            $this->withSession(['site_locale' => 'fa'])->get($oldUrl)->assertNotFound();
            $this->withSession(['site_locale' => 'en']);
            $post->password = 'secret';
            $post->save();
            $this->get($oldUrl)->assertNotFound();
        }
    }

    public function test_public_api_returns_only_the_live_revision_for_the_requested_language(): void
    {
        $post = Post::query()->create(['type' => 'post', 'status' => 'draft']);
        $lifecycle = app(PostLifecycle::class);
        $stream = $lifecycle->saveDraft($post, 'fa', ['title' => 'Published']);
        $lifecycle->approve($post, 'fa', (int) $stream->draft_revision_id);
        $lifecycle->publish($post, 'fa', (int) $stream->draft_revision_id);
        $lifecycle->saveDraft($post, 'fa', ['title' => 'Private draft']);
        $lifecycle->saveDraft($post, 'en', ['title' => 'English draft']);

        $url = route('api.content.show', ['type' => 'post', 'post' => $post->id]);
        $this->getJson($url.'?locale=fa')->assertOk()
            ->assertJsonPath('data.content.title', 'Published')
            ->assertDontSee('Private draft');
        $this->getJson($url.'?locale=en')->assertNotFound();
        $this->getJson(route('api.content.show', ['type' => 'page', 'post' => $post->id]).'?locale=fa')->assertNotFound();

        $post->password = 'secret';
        $post->save();
        $this->getJson($url.'?locale=fa')->assertNotFound();
    }

    public function test_public_projection_respects_registered_field_ownership(): void
    {
        PostTypeRegistry::register('memo')->translationFields(['title'])
            ->metadataFields(['public_note', 'internal_note'])
            ->fieldOwnership(['comment_status' => 'internal', 'metadata.internal_note' => 'internal']);
        $post = Post::query()->create(['type' => 'memo', 'status' => 'draft', 'comment_status' => true]);
        $post->storeMetadataBatch(['public_note' => 'Public', 'internal_note' => 'Secret']);

        $payload = app(\App\Services\Posts\PostPublicationProjection::class)
            ->sharedFields($post, $post->snapshot());

        $this->assertSame('Public', $payload['metadata']['public_note']);
        $this->assertArrayNotHasKey('internal_note', $payload['metadata']);
        $this->assertArrayNotHasKey('comment_status', $payload);
    }

    public function test_restoring_a_saved_post_revision_creates_a_new_live_release(): void
    {
        $this->actingAs(User::factory()->create());
        $created = $this->postJson(route('admin.posts.store', ['type' => 'post']).'?locale=en', [
            'status' => 'publish', 'slug' => 'revision-story',
            'translation' => ['en' => ['title' => 'Original title']],
        ])->assertOk();
        $id = (int) $created->json('data.id');
        $updated = $this->putJson(route('admin.posts.update', ['type' => 'post', 'post' => $id]).'?locale=en', [
            'status' => 'publish', 'slug' => 'revision-story', '_version' => $created->json('data.version'),
            '_edit_lock' => $created->json('data.edit_lock'),
            'translation' => ['en' => ['title' => 'Current live title']],
        ])->assertOk();
        $post = Post::findOrFail($id);
        $oldLive = \JobMetric\Post\Models\PostPublicationStream::query()
            ->where('post_id', $id)->where('locale', '*')->value('live_revision_id');
        $revision = $post->revisions()->oldest('id')->firstOrFail();
        $this->postJson(route('admin.posts.revisions.restore', [
            'type' => 'post', 'post' => $id, 'revision' => $revision->id,
        ]), ['_edit_lock' => $updated->json('data.edit_lock')])->assertOk();

        $this->getJson(route('api.content.show', ['type' => 'post', 'post' => $id]).'?locale=en')
            ->assertOk()->assertJsonPath('data.content.title', 'Original title');
        $this->assertNotSame($oldLive, \JobMetric\Post\Models\PostPublicationStream::query()
            ->where('post_id', $id)->where('locale', '*')->value('live_revision_id'));
        $this->assertSame('Original title', $post->fresh()->getTranslation('title', 'en'));
    }

    public function test_disabling_a_simple_post_withdraws_its_live_api_revision(): void
    {
        $this->actingAs(User::factory()->create());
        $created = $this->postJson(route('admin.posts.store', ['type' => 'post']).'?locale=en', [
            'status' => 'publish', 'slug' => 'withdrawn-story',
            'translation' => ['en' => ['title' => 'Initially public']],
        ])->assertOk();
        $id = (int) $created->json('data.id');
        $publicUrl = route('api.content.show', ['type' => 'post', 'post' => $id]).'?locale=en';
        $this->getJson($publicUrl)->assertOk();

        $this->postJson(route('admin.posts.bulk', ['type' => 'post']), [
            'operation' => 'deactivate', 'ids' => [$id],
        ])->assertOk();

        $this->getJson($publicUrl)->assertNotFound();
        $this->assertSame('disabled', Post::findOrFail($id)->status);
    }
}
