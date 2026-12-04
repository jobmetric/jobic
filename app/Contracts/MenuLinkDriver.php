<?php

declare(strict_types=1);

namespace App\Contracts;

use JobMetric\Form\FormBuilder;

/** Define one extensible destination type for menu taxonomy items. */
interface MenuLinkDriver
{
    /**
     * Identify the destination by its persistent key.
     *
     * @return string
     */
    public function key(): string;

    /**
     * Return the translated destination label.
     *
     * @return string
     */
    public function label(): string;

    /**
     * Describe the destination configuration fields.
     *
     * @return FormBuilder
     */
    public function form(): FormBuilder;

    /**
     * Validate the fields owned by this destination.
     *
     * @return array<string, mixed>
     */
    public function rules(): array;

    /**
     * Resolve an anonymous visitor's destination from saved metadata.
     *
     * @param array<string, mixed> $data
     * @param string $locale
     *
     * @return string|null
     */
    public function resolve(array $data, string $locale): ?string;
}
