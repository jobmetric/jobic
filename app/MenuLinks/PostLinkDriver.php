<?php

declare(strict_types=1);

namespace App\MenuLinks;

use App\Contracts\SearchableMenuLinkDriver;
use App\Services\Posts\PostStateAccess;
use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Builder;
use JobMetric\Form\FormBuilder;
use JobMetric\Post\Facades\PostTypeRegistry;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Services\PostLifecycle;

/** Adapt an opted-in post type to the menu destination picker. */
final readonly class PostLinkDriver implements SearchableMenuLinkDriver
{
    /**
     * Bind the driver to one registered content type.
     *
     * @param string $type
     *
     * @return void
     */
    public function __construct(private string $type)
    {
    }

    /**
     * Identify the driver independently of its translated label.
     *
     * @return string
     */
    public function key(): string
    {
        return 'post.'.$this->type;
    }

    /**
     * Translate the registered content type label.
     *
     * @return string
     */
    public function label(): string
    {
        return PostTypeRegistry::for($this->type)->getLabel() ?: $this->type;
    }

    /**
     * Leave schema fields empty because the destination uses a remote picker.
     *
     * @return FormBuilder
     */
    public function form(): FormBuilder
    {
        return new FormBuilder;
    }

    /**
     * Identify the metadata field that holds the selected post ID.
     *
     * @return string
     */
    public function targetField(): string
    {
        return 'menu_link_post_id';
    }

    /**
     * Validate the selected ID against the same visibility scope as search.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [$this->targetField() => ['bail', 'required', 'integer', 'min:1',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $this->visible()->whereKey($value)->exists()) {
                    $fail(__('taxonomies.link_target_unavailable'));
                }
            }]];
    }

    /**
     * Check the editor's permission to browse this content type.
     *
     * @return bool
     */
    public function selectable(): bool
    {
        $fallback = $this->type === 'page' ? 'admin.content.pages.view' : 'admin.content.posts.view';

        return app(AdminAccess::class)->allows(auth()->user(), PostTypeRegistry::for($this->type)->getViewPermission() ?? $fallback);
    }

    /**
     * Find readable records in any publication state.
     *
     * @return Builder<Post>
     */
    private function visible(): Builder
    {
        $query = Post::query()->where('type', $this->type);
        if (! $this->selectable()) {
            return $query->whereRaw('1 = 0');
        }

        return app(PostStateAccess::class)->scopeVisible($query, $this->type, auth()->user());
    }

    /**
     * Fetch the visible post backing a saved choice.
     *
     * @param mixed $id
     *
     * @return array{id: string, text: string, state: string, warning: string|null}|null
     */
    public function selected(mixed $id): ?array
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        $post = $id ? $this->visible()->find($id) : null;

        return $post ? $this->option($post) : null;
    }

    /**
     * Search translated post titles in a stable, bounded page.
     *
     * @param string|null $term
     * @param int $page
     *
     * @return array{results: list<array{id: string, text: string, state: string, warning: string|null}>, pagination: array{more: bool}}
     */
    public function search(?string $term, int $page): array
    {
        $query = $this->visible()->with('translations')->orderByDesc('id');
        if (filled($term)) {
            $query->whereHas('translations', fn ($translation) => $translation
                ->where('locale', app()->getLocale())->where('field', 'title')
                ->where('value', 'like', '%'.$term.'%'));
        }
        $results = $query->simplePaginate(20, ['*'], 'page', $page);

        return [
            'results' => $results->getCollection()->map(fn (Post $post): array => $this->option($post))->all(),
            'pagination' => ['more' => $results->hasMorePages()],
        ];
    }

    /**
     * Describe a record and any public availability issue to the editor.
     *
     * @param Post $post
     *
     * @return array{id: string, text: string, state: string, warning: string|null}
     */
    private function option(Post $post): array
    {
        $locale = app()->getLocale();
        $available = $this->publicUrl($post, $locale) !== null;
        $state = (string) $post->status;
        $label = __('taxonomies.link_status_'.$state);
        if ($label === 'taxonomies.link_status_'.$state) {
            $label = $state;
        }

        return [
            'id' => (string) $post->id,
            'text' => ($post->getTranslation('title', $locale) ?: '#'.$post->id).' · '.$label,
            'state' => $available ? 'available' : 'warning',
            'warning' => $available ? null : __('taxonomies.link_target_warning', ['status' => $label]),
        ];
    }

    /**
     * Resolve a saved record without relying on an administrator session.
     *
     * @param array<string, mixed> $data
     * @param string $locale
     *
     * @return string|null
     */
    public function resolve(array $data, string $locale): ?string
    {
        $id = filter_var($data['menu_link_post_id'] ?? null, FILTER_VALIDATE_INT);
        $post = $id ? Post::query()->where('type', $this->type)->find($id) : null;

        return $post ? $this->publicUrl($post, $locale) : null;
    }

    /**
     * Generate the website URL only when this language has a public release.
     *
     * @param Post $post
     * @param string $locale
     *
     * @return string|null
     */
    private function publicUrl(Post $post, string $locale): ?string
    {
        if (blank($post->slug) || filled($post->password) || app(PostLifecycle::class)->published($post, $locale) === null) {
            return null;
        }

        return route('site.content', ['type' => $this->type, 'post' => $post->id, 'path' => $post->getFullUrl()]);
    }
}
