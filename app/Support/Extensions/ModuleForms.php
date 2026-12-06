<?php

declare(strict_types=1);

namespace App\Support\Extensions;

use App\Support\Layouts\SiteThemes;
use App\Support\LocaleCatalog;
use App\Support\MenuLinks\WebsiteMenus;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use JobMetric\CustomField\CustomFieldBuilder;
use JobMetric\Form\FormBuilder;
use JobMetric\Form\Group\GroupBuilder;
use JobMetric\Form\Tab\TabBuilder;
use JobMetric\Post\Models\Post;
use JobMetric\Taxonomy\Models\Taxonomy;
use JsonException;
use ReflectionClass;

/**
 * Translate declarative module settings into the shared package form contract.
 */
final class ModuleForms
{
    /**
     * Read the settings definition from the module's extension manifest.
     *
     * @param class-string<JsonModule> $module
     *
     * @return array<string, mixed>
     * @throws JsonException
     * @throws InvalidArgumentException
     */
    public function definition(string $module): array
    {
        $path = dirname((new ReflectionClass($module))->getFileName()).'/extension.json';
        if (! is_file($path)) {
            throw new InvalidArgumentException('Missing module settings definition: '.$module);
        }

        $manifest = json_decode((string) file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
        $definition = $manifest['form'] ?? null;
        if (! is_array($definition) || ($definition['schema'] ?? null) !== 1
            || ! in_array($definition['layout'] ?? null, ['tabs', 'sections'], true)
            || ! is_array($definition['sections'] ?? null) || ! array_is_list($definition['sections'])) {
            throw new InvalidArgumentException('Invalid module settings definition: '.$module);
        }

        return $definition;
    }

    /**
     * Resolve persisted options against the module's declared defaults and static choices.
     *
     * @param class-string<JsonModule> $module
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     * @throws JsonException
     * @throws InvalidArgumentException
     */
    public function resolve(string $module, array $options): array
    {
        foreach ($this->definition($module)['sections'] as $section) {
            $fields = $section['fields'] ?? [];
            foreach ($section['groups'] ?? [] as $group) {
                $fields = [...$fields, ...$group['fields']];
            }
            foreach ($fields as $field) {
                if (! array_key_exists('default', $field)) {
                    continue;
                }
                $name = $field['name'];
                $value = $options[$name] ?? $field['default'];
                if (isset($field['options']) && ! isset($field['source'])
                    && (! is_scalar($value) || ! array_key_exists((string) $value, $field['options']))) {
                    $value = $field['default'];
                }
                $options[$name] = $value;
            }
        }

        return $options;
    }

    /**
     * Build the package form used for both display and instance validation.
     *
     * @param class-string<JsonModule> $module
     *
     * @return FormBuilder
     * @throws JsonException
     * @throws InvalidArgumentException
     */
    public function build(string $module): FormBuilder
    {
        $form = new FormBuilder;
        $ids = [];
        $sections = $this->definition($module)['sections'];
        $defaultSectionLabel = count($sections) === 1 ? 'admin.settings' : null;
        foreach ($sections as $index => $section) {
            $label = $section['label'] ?? $defaultSectionLabel;
            if (! is_array($section) || ! is_string($section['id'] ?? null)
                || ! preg_match('/\A[a-z][a-z0-9_-]*\z/', $section['id']) || isset($ids[$section['id']])
                || ! is_string($label) || $label === '') {
                throw new InvalidArgumentException('Invalid or repeated module settings section: '.$module);
            }
            $ids[$section['id']] = true;
            $form->tab(function (TabBuilder $tab) use ($section, $label, $index): void {
                $tab->id($section['id'])->label($label);
                if ($index === 0) {
                    $tab->selected();
                }
                $this->addFields($tab, $section['fields'] ?? []);
                foreach ($section['groups'] ?? [] as $group) {
                    if (! is_array($group) || ! is_string($group['label'] ?? null) || ! is_array($group['fields'] ?? null)) {
                        throw new InvalidArgumentException('Invalid module settings group.');
                    }
                    if ($group['localized'] ?? false) {
                        foreach (LocaleCatalog::all() as $locale => $language) {
                            $tab->group(function (GroupBuilder $builder) use ($group, $locale, $language): void {
                                $builder->label(trans($group['label'], ['language' => $language['name']]));
                                $this->addFields($builder, $group['fields'], $locale);
                            });
                        }
                    } else {
                        $tab->group(function (GroupBuilder $builder) use ($group): void {
                            $builder->label($group['label']);
                            $this->addFields($builder, $group['fields']);
                        });
                    }
                }
            });
        }

        return $form;
    }

    /**
     * Add declarative fields to a tab or a group.
     *
     * @param TabBuilder|GroupBuilder $container
     * @param list<array<string, mixed>> $fields
     * @param string|null $groupLocale
     *
     * @return void
     * @throws InvalidArgumentException
     */
    private function addFields(TabBuilder|GroupBuilder $container, array $fields, ?string $groupLocale = null): void
    {
        foreach ($fields as $field) {
            $type = $field['type'] ?? null;
            if (! in_array($type, ['select', 'text', 'password', 'icon_picker'], true)
                || ! is_string($field['name'] ?? null) || ! preg_match('/\A[a-z][a-z0-9_]*\z/', $field['name'])
                || ! is_string($field['label'] ?? null)) {
                throw new InvalidArgumentException('Invalid module setting field.');
            }

            if ($type === 'text' && ($field['localized'] ?? false)) {
                $localized = [];
                foreach (LocaleCatalog::all() as $locale => $language) {
                    if ($groupLocale !== null && $groupLocale !== $locale) {
                        continue;
                    }
                    $localized[] = array_replace($field, [
                        'name' => $field['name'].'_'.$locale,
                        'label' => trans($field['label'], ['language' => $language['name']]),
                        'localized' => false,
                    ]);
                }
                $this->addFields($container, $localized);

                continue;
            }

            $container->customField(function (CustomFieldBuilder $builder) use ($field, $type): void {
                $rules = [($field['required'] ?? false) ? 'required' : 'nullable'];
                $control = match ($type) {
                    'select' => $builder::select(),
                    'password' => $builder::password(),
                    'icon_picker' => $builder::iconPicker(),
                    'text' => $builder::text(),
                };
                $control->name($field['name'])->label($field['label']);
                if (isset($field['default']) && $type !== 'password') {
                    $control->value($field['default']);
                }
                if ($type === 'select') {
                    [$options, $constraints] = $this->choices($field);
                    if ($field['multiple'] ?? false) {
                        $control->multiple();
                        $constraints = ['array', 'list', 'max:24', Rule::in(array_column($options, 'value'))];
                    }
                    $control->options($options)->validation([...$rules, ...$constraints]);
                } elseif ($type === 'icon_picker') {
                    $control->validation($rules);
                } else {
                    $control->validation([...$rules, 'string', 'max:'.max(1, min((int) ($field['max_length'] ?? 255), 4096))]);
                }
            });
        }
    }

    /**
     * Resolve translated choices and enforce the same allowlist during form saves.
     *
     * @param array<string, mixed> $field
     *
     * @return array{0: list<array{label: string, value: string, selected?: bool}>, 1: list<mixed>}
     * @throws InvalidArgumentException
     */
    private function choices(array $field): array
    {
        $options = [];
        foreach ($field['options'] ?? [] as $value => $label) {
            if (! is_string($label)) {
                throw new InvalidArgumentException('Module settings options require translation labels.');
            }
            $options[] = [
                'label' => trans($label),
                'value' => (string) $value,
                'selected' => isset($field['default']) && (string) $field['default'] === (string) $value,
            ];
        }

        $source = $field['source'] ?? null;
        return match ($source) {
            null => [$options, [Rule::in(array_column($options, 'value'))]],
            'menus' => [
                [...$options, ...app(WebsiteMenus::class)->options()],
                ['integer', Rule::exists(Taxonomy::class, 'id')->where('type', 'menu')],
            ],
            'banners' => [
                [...$options, ...Post::query()->where('type', 'banner')->orderBy('id')->get()->map(fn (Post $banner): array => [
                    'label' => $banner->getTranslation('title') ?: '#'.$banner->id,
                    'value' => (string) $banner->id,
                ])->all()],
                ['integer', Rule::exists(Post::class, 'id')->where('type', 'banner')->whereNull('deleted_at')],
            ],
            'website_content' => [
                Post::query()->whereIn('type', ['post', 'page'])->with('translations')->latest('id')
                    ->get()->map(fn (Post $post): array => [
                        'label' => trans('site.content_module.types.'.$post->type).' · '.($post->getTranslation('title') ?: '#'.$post->id),
                        'value' => (string) $post->id,
                    ])->all(),
                [],
            ],
            'theme_menu_views' => $this->withThemeViews($options),
            'slide_starts' => $this->withSlideStarts($options),
            default => throw new InvalidArgumentException('Unknown module settings source: '.$source),
        };
    }

    /**
     * Append menu views supplied by the currently active website theme.
     *
     * @param list<array{label: string, value: string, selected?: bool}> $options
     *
     * @return array{0: list<array{label: string, value: string, selected?: bool}>, 1: list<mixed>}
     */
    private function withThemeViews(array $options): array
    {
        foreach (app(SiteThemes::class)->menuViews() as $key => $view) {
            $options[] = ['label' => $view['label'], 'value' => $key];
        }

        return [$options, [Rule::in(array_column($options, 'value'))]];
    }

    /**
     * Append the numbered start positions available in the slideshow editor.
     *
     * @param list<array{label: string, value: string}> $options
     *
     * @return array{0: list<array{label: string, value: string}>, 1: list<mixed>}
     */
    private function withSlideStarts(array $options): array
    {
        foreach (range(1, 20) as $position) {
            $options[] = ['label' => trans('site.carousel_short_slide', ['number' => $position]), 'value' => (string) $position];
        }

        return [$options, [Rule::in(array_column($options, 'value'))]];
    }
}
