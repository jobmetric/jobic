<?php

declare(strict_types=1);

namespace App\Http\Requests\Site;

use App\Support\LocaleCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validate a visitor's language selection against the active registry.
 */
class WebsiteLanguageRequest extends FormRequest
{
    /**
     * Return the rules for a public website language selection.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['locale' => ['required', 'string', Rule::in(LocaleCatalog::codes())]];
    }
}
