<?php

declare(strict_types=1);

namespace App\Extensions\Theme\Parto;

use JobMetric\Extension\Contracts\AbstractExtension;
use JobMetric\Extension\Kernel\ExtensionCore;
use JobMetric\Form\FormBuilder;

/**
 * Register the bundled Flat theme for website layout testing.
 */
final class Parto extends AbstractExtension
{
    /**
     * Configure the theme extension.
     *
     * @param ExtensionCore $extension
     *
     * @return void
     */
    public function configuration(ExtensionCore $extension): void {}

    /**
     * Provide the theme instance form.
     *
     * @return FormBuilder
     */
    public function form(): FormBuilder
    {
        return new FormBuilder;
    }

    /**
     * Leave rendering to the theme homepage view.
     *
     * @param array<string, mixed> $options
     *
     * @return string|null
     */
    public function handle(array $options = []): ?string
    {
        return null;
    }
}
