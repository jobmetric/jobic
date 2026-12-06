<?php

declare(strict_types=1);

namespace App\Extensions\Module\JobicFreeContent;

use JobMetric\CustomField\Contracts\FieldContract;
use JobMetric\CustomField\Core\BaseCustomField;

/** Render Free Content's multiline input and single-image picker. */
final class FreeContentField extends BaseCustomField implements FieldContract
{
    /**
     * Return the module-specific custom field key.
     *
     * @return string
     */
    public static function type(): string
    {
        return 'jobic_free_content';
    }

    /**
     * Expose the incoming persisted field value to Blade.
     *
     * @return string
     */
    public function savedValue(): string
    {
        return (string) ($this->attributes['value'] ?? '');
    }

    /**
     * Return the trusted module script for browsing the existing File Manager API.
     *
     * @return string
     */
    public function pickerScript(): string
    {
        return (string) file_get_contents(__DIR__.'/assets/picker.js');
    }
}
