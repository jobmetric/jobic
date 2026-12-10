<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Validate a request to invite an email address to a system role. */
final class InvitationRequest extends FormRequest
{
    /**
     * Limit invitation input to the email address and role.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['email' => ['required', 'email', 'max:255'], 'role_id' => ['required', 'integer', 'min:1']];
    }
}
