<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Validate a confirmed account recovery operation. */
final class RecoverAccountRequest extends FormRequest
{
    /**
     * Require the administrator's password before removing a second factor.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'operation' => ['required', 'in:password_link,reset_two_factor'],
            'current_password' => ['required_if:operation,reset_two_factor', 'nullable', 'string', 'max:255'],
        ];
    }
}
