<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Validate filters and server-side pagination for the invitations list. */
final class InvitationTableRequest extends FormRequest
{
    /**
     * Restrict searchable status and supported page sizes.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,expired,cancelled,accepted'],
            'draw' => ['nullable', 'integer', 'min:0'],
            'start' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'length' => ['nullable', 'integer', 'in:10,25,50,100'],
        ];
    }
}
