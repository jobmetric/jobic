<?php

declare(strict_types=1);

namespace App\Extensions\Module\JobicTaxonomyList;

use App\Support\Extensions\ModuleForms;
use App\Support\TaxonomyPresentation;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;
use JobMetric\CustomField\CustomFieldBuilder;
use JobMetric\Extension\Contracts\AbstractExtension;
use JobMetric\Extension\Kernel\ExtensionCore;
use JobMetric\Form\FormBuilder;
use JobMetric\MultiCalendar\Helpers\NumberTransliterator;
use JobMetric\Post\Models\Post;
use JobMetric\Taxonomy\Models\Taxonomy;

/** Present public categories and tags with editorial list and image layouts. */
final class JobicTaxonomyList extends AbstractExtension
{
    /**
     * Register the module with the extension kernel.
     *
     * @param ExtensionCore $extension
     *
     * @return void
     */
    public function configuration(ExtensionCore $extension): void
    {
        app('translator')->addNamespace('jobic-terms', __DIR__.'/lang');
        $extension->hasRoute();
    }

    /**
     * Build the module form with translated category and tag choices.
     *
     * @return FormBuilder
     */
    public function form(): FormBuilder
    {
        app('translator')->addNamespace('jobic-terms', __DIR__.'/lang');
        $form = app(ModuleForms::class)->build(self::class);
        foreach ($form->getAllCustomFields() as $field) {
            if ($field->params['name'] !== 'term_ids') {
                continue;
            }

            $terms = Taxonomy::query()->whereIn('type', ['category', 'tag'])
                ->with('translations')->orderBy('type')->orderBy('ordering')->orderBy('id')->get();
            $choices = $terms->map(fn (Taxonomy $term): array => [
                'label' => trans('posts.'.$term->type).' · '.TaxonomyPresentation::name($term),
                'value' => (string) $term->id,
            ])->all();
            $field->options = CustomFieldBuilder::select()->name('term_ids')->multiple()->options($choices)->build()->options;
            $field->validation = ['nullable', 'array', 'list', 'max:48', Rule::in(array_column($choices, 'value'))];
        }

        return $form;
    }

    /**
     * Resolve configured terms and link to the filtered public blog.
     *
     * @param array<string, mixed> $options
     *
     * @return string|null
     */
    public function handle(array $options = []): ?string
    {
        app('translator')->addNamespace('jobic-terms', __DIR__.'/lang');
        $settings = app(ModuleForms::class)->resolve(self::class, $options);
        $locale = app()->getLocale();
        $ids = array_values(array_unique(array_map('intval', (array) ($settings['term_ids'] ?? []))));
        $types = $settings['types'] === 'all' ? ['category', 'tag'] : [$settings['types']];
        $terms = Taxonomy::query()->whereIn('type', $types)->where('status', true)
            ->whereHas('slugRecord')->with(['translations', 'slugRecord']);
        if ($settings['source'] === 'manual') {
            $terms->whereKey($ids);
        }
        if ((string) $settings['roots'] === '1') {
            $terms->whereNull('parent_id');
        }
        if ((string) $settings['show_image'] === '1') {
            $terms->with(['files' => fn ($media) => $media->where('type', 'f')
                ->where($media->qualifyColumn('collection'), 'public')->where('mime_type', 'like', 'image/%')]);
        }

        $terms = $terms->orderBy('ordering')->orderBy('id')->get()->filter(fn (Taxonomy $term) => filled($term->slug));
        $terms = match ($settings['order']) {
            'selection' => $settings['source'] === 'manual'
                ? $terms->sortBy(fn (Taxonomy $term) => array_search((int) $term->id, $ids, true)) : $terms,
            'name' => $terms->sortBy(fn (Taxonomy $term) => TaxonomyPresentation::name($term), SORT_NATURAL | SORT_FLAG_CASE),
            'newest' => $terms->sortByDesc('id'),
            default => $terms,
        };

        $counts = (string) $settings['show_count'] === '1' || (string) $settings['hide_empty'] === '1'
            ? $this->counts($terms->modelKeys(), $locale) : [];
        $terms = $terms->filter(fn (Taxonomy $term) => (string) $settings['hide_empty'] !== '1' || ($counts[$term->id] ?? 0) > 0);
        if ($settings['limit'] !== 'all') {
            $terms = $terms->take((int) $settings['limit']);
        }
        $items = $terms->map(function (Taxonomy $term) use ($counts, $locale): array {
            $images = $term->relationLoaded('files') ? $term->files : collect();
            $image = $images->firstWhere('pivot.collection', 'base') ?? $images->firstWhere('pivot.collection', 'seo_image');

            return [
                'title' => TaxonomyPresentation::name($term),
                'type' => $term->type,
                'url' => route('jobic.taxonomy-list.archive', ['type' => $term->type, 'slug' => $term->slug]),
                'image' => $image ? route('media.image.responsive', ['uuid' => $image->uuid]
                    + (in_array($image->mime_type, ['image/jpeg', 'image/png', 'image/webp', 'image/bmp'], true)
                        ? ['w' => 640, 'h' => 480] : [])) : null,
                'count' => trans_choice('jobic-terms::module.article_count', $counts[$term->id] ?? 0, [
                    'number' => NumberTransliterator::trNum((string) ($counts[$term->id] ?? 0), $locale),
                ]),
            ];
        });
        if ($items->isEmpty()) {
            return null;
        }

        $heading = trim((string) ($settings['heading_'.$locale] ?? ''));
        $body = trim((string) ($settings['body_'.$locale] ?? ''));
        $stylesheet = file_get_contents(__DIR__.'/assets/module.css');

        return View::file(__DIR__.'/resources/views/list.blade.php', compact('settings', 'items', 'heading', 'body', 'stylesheet'))->render();
    }

    /**
     * Count matching published articles for each requested term.
     *
     * @param list<int> $ids
     * @param string $locale
     *
     * @return array<int, int>
     */
    private function counts(array $ids, string $locale): array
    {
        if ($ids === []) {
            return [];
        }

        $pivot = config('taxonomy.tables.taxonomy_relation');
        $posts = new Post;

        return Post::query()->where($posts->qualifyColumn('type'), 'post')->whereNull('password')
            ->published()->liveInLocale($locale)
            ->join($pivot, fn ($join) => $join->on($pivot.'.taxonomizable_id', '=', $posts->qualifyColumn('id'))
                ->where($pivot.'.taxonomizable_type', $posts->getMorphClass()))
            ->whereIn($pivot.'.taxonomy_id', $ids)->groupBy($pivot.'.taxonomy_id')
            ->selectRaw($pivot.'.taxonomy_id, COUNT(DISTINCT '.$posts->qualifyColumn('id').') AS total')
            ->pluck('total', 'taxonomy_id')->map(fn ($count): int => (int) $count)->all();
    }
}
