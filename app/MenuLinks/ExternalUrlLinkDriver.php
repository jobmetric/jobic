<?php

declare(strict_types=1);

namespace App\MenuLinks;

use App\Contracts\MenuLinkDriver;
use JobMetric\CustomField\CustomFieldBuilder;
use JobMetric\Form\FormBuilder;
use JobMetric\Form\Tab\TabBuilder;

/** Collect an absolute external URL for a menu item. */
final class ExternalUrlLinkDriver implements MenuLinkDriver
{
    /**
     * Identify the destination by its persistent key.
     *
     * @return string
     */
    public function key(): string
    {
        return 'external';
    }

    /**
     * Return the translated destination label.
     *
     * @return string
     */
    public function label(): string
    {
        return __('taxonomies.link_driver_external');
    }

    /**
     * Describe the destination configuration fields.
     *
     * @return FormBuilder
     */
    public function form(): FormBuilder
    {
        return (new FormBuilder)->tab(function (TabBuilder $tab): void {
            $tab->id('destination')->label('taxonomies.link_destination')->selected()
                ->customField(function (CustomFieldBuilder $field): void {
                    $field::text()->name('menu_link_url')->label('taxonomies.link_url')->validation('required|url|max:2048');
                });
        });
    }

    /**
     * Validate the fields owned by this destination.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['menu_link_url' => ['required', 'url:http,https', 'max:2048']];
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
        $url = $data['menu_link_url'] ?? null;

        return is_string($url) ? $url : null;
    }
}
