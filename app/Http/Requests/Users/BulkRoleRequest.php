<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Validate a bounded, explicit role membership operation. */
final class BulkRoleRequest extends FormRequest
{
    /**
     * Accept one role and a distinct user selection.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'operation' => ['required', 'in:add,remove'],
            'role_id' => ['required', 'integer', 'min:1'],
            'preview' => ['sometimes', 'boolean'],
        ];
    }
}
