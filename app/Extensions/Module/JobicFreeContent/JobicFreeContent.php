<?php

declare(strict_types=1);

namespace App\Extensions\Module\JobicFreeContent;

use App\Support\Extensions\ModuleForms;
use App\Support\LocaleCatalog;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use JobMetric\Extension\Contracts\AbstractExtension;
use JobMetric\Extension\Kernel\ExtensionCore;
use JobMetric\Form\FormBuilder;
use JobMetric\Media\Models\Media;

/** Render multilingual editorial content with an optional file-manager image. */
final class JobicFreeContent extends AbstractExtension
{
    private const LINK_PATTERN = '~\A(?:https?://[^\s]+|/(?![/\\\\])[^\s\\\\]*)\z~iu';

    /**
     * Register the module with the extension kernel.
     *
     * @param ExtensionCore $extension
     *
     * @return void
     */
    public function configuration(ExtensionCore $extension): void
    {
        $this->registerResources();
    }

    /**
     * Build the instance form using module-owned image and text fields.
     *
     * @return FormBuilder
     */
    public function form(): FormBuilder
    {
        $this->registerResources();
        $form = app(ModuleForms::class)->build(self::class);
        foreach ($form->getAllCustomFields() as $field) {
            $name = $field->params['name'];
            if (Str::startsWith($name, ['heading_', 'body_', 'alt_']) || $name === 'image_id') {
                $field->params['full_width'] = true;
            }
            if (Str::startsWith($name, ['heading_', 'body_', 'button_', 'alt_'])) {
                $field->params['input_direction'] = LocaleCatalog::direction(Str::after($name, '_'));
            }
            if ($name === 'image_id' || str_starts_with($name, 'body_')) {
                $field->type = FreeContentField::type();
            }
            if ($name === 'image_id') {
                $field->params['file_manager'] = true;
                $field->validation = ['nullable', 'integer', Rule::exists(Media::class, 'id')
                    ->where('type', 'f')->where('collection', 'public')->whereNull('deleted_at')
                    ->where(fn ($query) => $query->where('mime_type', 'like', 'image/%'))];
            } elseif (str_starts_with($name, 'link_')) {
                $field->params['input_direction'] = 'ltr';
                $field->validation = ['nullable', 'string', 'max:2048', 'regex:'.self::LINK_PATTERN];
            }
        }

        return $form;
    }

    /**
     * Render text, an image, or a combination of both.
     *
     * @param array<string, mixed> $options
     *
     * @return string|null
     */
    public function handle(array $options = []): ?string
    {
        $settings = app(ModuleForms::class)->resolve(self::class, $options);
        $locale = app()->getLocale();
        $image = self::image($settings['image_id'] ?? null);
        $heading = trim((string) ($settings['heading_'.$locale] ?? ''));
        $body = trim((string) ($settings['body_'.$locale] ?? ''));
        $alt = trim((string) ($settings['alt_'.$locale] ?? ''));
        $button = trim((string) ($settings['button_'.$locale] ?? ''));
        $url = trim((string) ($settings['link_'.$locale] ?? ''));
        $link = $this->validLink($url) ? $url : null;

        if (! $image && $heading === '' && $body === '' && ($button === '' || $link === null)) {
            return null;
        }

        $stylesheet = file_get_contents(__DIR__.'/assets/module.css');

        return View::file(__DIR__.'/resources/views/content.blade.php',
            compact('settings', 'image', 'heading', 'body', 'alt', 'button', 'link', 'stylesheet'))->render();
    }

    /**
     * Find a single public image without exposing private File Manager assets.
     *
     * @param mixed $id
     *
     * @return Media|null
     */
    public static function image(mixed $id): ?Media
    {
        return filter_var($id, FILTER_VALIDATE_INT)
            ? Media::query()->where('type', 'f')->where('collection', 'public')->where('mime_type', 'like', 'image/%')->find((int) $id)
            : null;
    }

    /**
     * Accept only absolute HTTP links or internal absolute paths.
     *
     * @param string $url
     *
     * @return bool
     */
    private function validLink(string $url): bool
    {
        return preg_match(self::LINK_PATTERN, $url) === 1;
    }

    /**
     * Register translations and the module field without changing shared registries elsewhere.
     *
     * @return void
     */
    private function registerResources(): void
    {
        app('translator')->addNamespace('jobic-free', __DIR__.'/lang');
        $registry = app('CustomFieldRegistry');
        if (! isset($registry->all()[FreeContentField::type()])) {
            $registry->register(new FreeContentField);
        }
        View::addNamespace('custom-field-'.Str::kebab(FreeContentField::type()), __DIR__.'/views');
    }
}
