<?php

declare(strict_types=1);

namespace App\Http\Requests\Taxonomies;

use Illuminate\Foundation\Http\FormRequest;

/** Bound menu picker searches before querying the content inventory. */
final class MenuTargetsRequest extends FormRequest
{
    /**
     * Specify the accepted search text and page index.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:100'], 'page' => ['sometimes', 'integer', 'between:1,10000']];
    }
}
