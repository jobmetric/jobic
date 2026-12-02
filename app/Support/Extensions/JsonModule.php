<?php

declare(strict_types=1);

namespace App\Support\Extensions;

use JobMetric\Extension\Contracts\AbstractExtension;
use JobMetric\Form\FormBuilder;

/**
 * Build module instance settings from the module's declarative form definition.
 */
abstract class JsonModule extends AbstractExtension
{
    /**
     * Resolve a fresh package form for rendering and validating this module's settings.
     *
     * @return FormBuilder
     * @throws \JsonException
     * @throws \InvalidArgumentException
     */
    final public function form(): FormBuilder
    {
        return app(ModuleForms::class)->build(static::class);
    }

    /**
     * Apply the module's declared defaults to its saved display options.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     * @throws \JsonException
     * @throws \InvalidArgumentException
     */
    final protected function settings(array $options): array
    {
        return app(ModuleForms::class)->resolve(static::class, $options);
    }
}
