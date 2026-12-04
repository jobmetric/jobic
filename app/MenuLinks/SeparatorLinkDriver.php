<?php

declare(strict_types=1);

namespace App\MenuLinks;

use App\Contracts\MenuLinkDriver;
use JobMetric\Form\FormBuilder;

/** Render a non-clickable separator in a menu. */
final class SeparatorLinkDriver implements MenuLinkDriver
{
    /**
     * Identify the destination by its persistent key.
     *
     * @return string
     */
    public function key(): string
    {
        return 'separator';
    }

    /**
     * Return the translated destination label.
     *
     * @return string
     */
    public function label(): string
    {
        return __('taxonomies.link_driver_separator');
    }

    /**
     * Describe the destination configuration fields.
     *
     * @return FormBuilder
     */
    public function form(): FormBuilder
    {
        return new FormBuilder;
    }

    /**
     * Validate the fields owned by this destination.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
    /**
     * Resolve the configured destination for a public menu.
     *
     * @param array<string, mixed> $data
     * @param string $locale
     *
     * @return string|null
     */
    public function resolve(array $data, string $locale): ?string
    {
        return null;
    }
}
