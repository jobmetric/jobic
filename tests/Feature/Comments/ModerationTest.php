<?php

declare(strict_types=1);

namespace Tests\Feature\Comments;

use App\Facades\Hooks;
use App\Models\User;
use App\Services\Posts\Posts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use JobMetric\Comment\Models\Comment;
use JobMetric\Comment\Moderation;
use JobMetric\Post\Facades\PostTypeRegistry;
use JobMetric\Post\Models\Post;
use JobMetric\Rolix\Models\Role;
use Tests\TestCase;

final class ModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_submission_and_versioned_moderation_use_the_same_content(): void
    {
        $actor = User::factory()->create();
        $post = $this->publish($actor, 'post', 'moderated-article');
        $page = $this->publish($actor, 'page', 'moderated-page');
        $closed = $this->publish($actor, 'post', 'closed-article', false);
        $this->withSession(['site_locale' => 'en']);
        $this->get('/blog/moderated-article')->assertOk()->assertSee('Sign in to leave a comment');
        $this->postJson(route('site.comments.store', $post), ['text' => 'Guest text'])->assertUnauthorized();
        $this->getJson(route('admin.comments.data'))->assertUnauthorized();
        $this->actingAs($actor);
        $this->get(route('admin.comments.index'))->assertOk()->assertSee('data-comment-queue', false);
        $this->get('/blog/moderated-article')->assertOk()->assertSee('data-comment-submit', false);
        $this->postJson(route('site.comments.store', $closed), ['text' => 'Closed submission'])->assertNotFound();
        $this->postJson(route('site.comments.store', $post), ['text' => '<b>Article comment</b>'])->assertCreated();
        $this->postJson(route('site.comments.store', $page), ['text' => 'Page comment'])->assertCreated();
        $first = Comment::where('commentable_id', $post->id)->sole();
        $second = Comment::where('commentable_id', $page->id)->sole();
        $this->get('/blog/moderated-article')->assertDontSee('Article comment');
        $this->getJson(route('admin.comments.data'))->assertOk()->assertJsonPath('data.counts.pending', 2);
        $this->getJson(route('admin.comments.data', ['source' => 'page']))->assertOk()->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $second->id);
        $this->getJson(route('admin.comments.show', $first->id))->assertOk()->assertJsonPath('data.text', '<b>Article comment</b>');

        $this->transition('approved', [$first->id => 0])->assertOk();
        $this->get('/blog/moderated-article')->assertSee('&lt;b&gt;Article comment&lt;/b&gt;', false)
            ->assertDontSee('<b>Article comment</b>', false);
        $this->transition('spam', [$first->id => 0, $second->id => 0])->assertConflict();
        $this->assertSame('pending', app(Moderation::class)->outcome($second)['state']);
        $this->transition('spam', [$first->id => 1, $second->id => 0])->assertOk();
        $this->getJson(route('admin.comments.data', ['state' => 'spam']))->assertOk()->assertJsonCount(2, 'data.items');
        $this->get('/blog/moderated-article')->assertDontSee('Article comment');
    }

    public function test_legacy_approval_is_read_and_hook_veto_keeps_every_record_unchanged(): void
    {
        $actor = User::factory()->create();
        $post = $this->publish($actor, 'post', 'legacy-article');
        $first = app(Moderation::class)->submit($post, 'Legacy comment', $actor->id);
        $first->update(['approved_at' => now(), 'approved_by' => $actor->id]);
        $second = app(Moderation::class)->submit($post, 'Pending comment', $actor->id);
        $this->actingAs($actor);
        $this->getJson(route('admin.comments.data'))->assertOk()->assertJsonPath('data.counts.approved', 1);
        Hooks::addAction('jobic.comments.moderation.saving', function (array $context) use ($actor, $first, $second): void {
            $this->assertSame(['ids' => [$first->id, $second->id], 'state' => 'rejected', 'user_id' => $actor->id], $context);
            throw \Illuminate\Validation\ValidationException::withMessages(['state' => 'Veto']);
        });
        $this->transition('rejected', [$first->id => 0, $second->id => 0])->assertUnprocessable();
        $this->assertNotNull($first->fresh()->approved_at);
        $this->assertSame('pending', app(Moderation::class)->outcome($second)['state']);
    }

    public function test_roles_scope_queue_counts_details_and_bulk_changes_to_allowed_content(): void
    {
        $actor = User::factory()->create();
        $post = $this->publish($actor, 'post', 'visible-article');
        $page = $this->publish($actor, 'page', 'restricted-page');
        $first = app(Moderation::class)->submit($post, 'Visible', $actor->id);
        $second = app(Moderation::class)->submit($page, 'Restricted', $actor->id);
        $moderator = User::factory()->create();
        $role = Role::query()->create([
            'type' => 'system', 'name' => 'Comment moderator',
            'allow' => ['admin.content.comments.manage', 'admin.content.posts.view'],
            'deny' => [], 'is_super' => false, 'is_default' => false, 'ordering' => 1,
        ]);
        $moderator->assignRole($role);
        $this->actingAs($moderator);
        $this->getJson(route('admin.comments.data'))->assertOk()
            ->assertJsonPath('data.counts.pending', 1)->assertJsonPath('data.items.0.id', $first->id);
        $this->getJson(route('admin.comments.show', $second->id))->assertNotFound();
        $this->transition('approved', [$first->id => 0, $second->id => 0])->assertNotFound();
        $this->assertNull($first->fresh()->approved_at);
        $this->transition('approved', [$first->id => 0])->assertOk();
    }

    public function test_a_registered_comment_enabled_post_type_uses_the_same_queue(): void
    {
        PostTypeRegistry::register('field-note')->label('Field notes')->translationFields(['title'])
            ->permission('admin.content.posts')->url('notes')->menuLink()->comments();
        $actor = User::factory()->create();
        $record = $this->publish($actor, 'field-note', 'field-observation');
        $this->actingAs($actor)->withSession(['site_locale' => 'en']);
        $this->get(\App\Support\PublicContentUrl::for($record))->assertOk()->assertSee('data-comment-submit', false);
        $this->postJson(route('site.comments.store', $record), ['text' => 'Note comment'])->assertCreated();
        $this->getJson(route('admin.comments.data', ['source' => 'field-note']))->assertOk()
            ->assertJsonPath('data.items.0.preview', 'Note comment');
    }

    public function test_queue_returns_selected_avatar_and_honors_bounded_page_length(): void
    {
        $actor = User::factory()->create(['avatar_preset' => 7]);
        $post = $this->publish($actor, 'post', 'paged-comments');
        $moderation = app(Moderation::class);
        for ($index = 1; $index <= 11; $index++) {
            $moderation->submit($post, 'Comment '.$index, $actor->id);
        }

        $this->actingAs($actor);
        $this->getJson(route('admin.comments.data', ['length' => 10, 'page' => 2]))->assertOk()
            ->assertJsonPath('data.pages', 2)->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.avatar', $actor->avatarUrl())
            ->assertJsonMissingPath('data.items.0.email');
        $this->getJson(route('admin.comments.data', ['length' => 25]))->assertOk()
            ->assertJsonPath('data.pages', 1)->assertJsonCount(11, 'data.items');
        $this->getJson(route('admin.comments.data', ['length' => 1000]))->assertUnprocessable();
    }

    public function test_author_and_submission_period_filters_combine_before_pagination(): void
    {
        $actor = User::factory()->create(['name' => 'Nila Author']);
        $other = User::factory()->create(['name' => 'Another Writer']);
        $post = $this->publish($actor, 'post', 'filtered-comments');
        $moderation = app(Moderation::class);
        $old = $moderation->submit($post, 'Older comment', $actor->id);
        $old->forceFill(['created_at' => now()->subDays(8)])->save();
        $recent = $moderation->submit($post, 'Recent comment', $actor->id);
        $moderation->submit($post, 'Comment by someone else', $other->id);

        $this->actingAs($actor);
        $this->getJson(route('admin.comments.data', ['author' => 'Nila', 'period' => 7, 'source' => 'post', 'state' => 'pending']))
            ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', $recent->id)
            ->assertJsonPath('data.counts.pending', 3);
        $this->getJson(route('admin.comments.data', ['period' => 999]))->assertUnprocessable();
    }

    private function publish(User $actor, string $type, string $slug, bool $open = true): Post
    {
        $result = app(Posts::class)->save($type, [
            'status' => 'publish', 'slug' => $slug, 'comment_status' => $open,
            'translation' => ['en' => ['title' => $slug]],
        ], null, $actor);
        $this->assertTrue($result->ok);

        return Post::query()->where('type', $type)->whereHas('slugRecord', fn ($query) => $query->where('slug', $slug))->sole();
    }

    private function transition(string $state, array $versions): \Illuminate\Testing\TestResponse
    {
        $items = [];
        foreach ($versions as $id => $version) {
            $items[] = compact('id', 'version');
        }

        return $this->postJson(route('admin.comments.moderate'), compact('state', 'items'));
    }
}
