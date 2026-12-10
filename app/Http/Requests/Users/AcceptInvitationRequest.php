<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** Validate the identity fields supplied by the invitation recipient. */
final class AcceptInvitationRequest extends FormRequest
{
    /**
     * Require a display name and a confirmed password.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'confirmed', Password::min(12)],
            'password_confirmation' => ['required', 'string'],
        ];
    }
}
