<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Validate the intended recipient of editorial responsibility. */
final class HandoffRequest extends FormRequest
{
    /**
     * Require a recipient account identifier.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'recipient' => ['required', 'integer', 'min:1'],
            'post_ids' => ['required', 'array', 'min:1', 'max:100'],
            'post_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
