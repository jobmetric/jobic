<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validate filters for the administrative account activity feed. */
final class ActivityRequest extends FormRequest
{
    public const TYPES = ['login_success', 'login_failure', 'users', 'roles'];
    public const FILTER_TYPES = [...self::TYPES, 'user_security', 'invitation_security'];

    /**
     * Limit the event type, time span, account search and page.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'event' => ['nullable', Rule::in(self::FILTER_TYPES)],
            'days' => ['nullable', 'integer', Rule::in([7, 30, 90])],
            'draw' => ['nullable', 'integer', 'min:0'],
            'start' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'length' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
        ];
    }
}
