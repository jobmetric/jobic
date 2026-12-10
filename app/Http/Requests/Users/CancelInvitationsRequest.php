<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Validate an explicit, bounded set of invitation IDs. */
final class CancelInvitationsRequest extends FormRequest
{
    /**
     * Restrict bulk cancellation to unique positive identifiers.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'],
        ];
    }
}
