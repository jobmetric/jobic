<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Validate an opaque browser session reference or a revoke-all request. */
final class RevokeSessionRequest extends FormRequest
{
    /**
     * Restrict browser references to the public HMAC representation.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'scope' => ['required', 'in:one,all'],
            'reference' => ['required_if:scope,one', 'prohibited_if:scope,all', 'nullable', 'regex:/\A[a-f0-9]{64}\z/'],
        ];
    }
}
