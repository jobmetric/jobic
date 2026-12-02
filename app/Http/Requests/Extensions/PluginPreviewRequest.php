<?php

declare(strict_types=1);

namespace App\Http\Requests\Extensions;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validate the device and unsaved settings envelope for a plugin preview.
 */
final class PluginPreviewRequest extends FormRequest
{
    /**
     * Return the allowed preview request fields.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['device' => ['required', 'in:desktop,mobile'], 'fields' => ['sometimes', 'array']];
    }
}
