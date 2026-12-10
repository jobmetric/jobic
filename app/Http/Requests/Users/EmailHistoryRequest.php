<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Services\Users\EmailHistory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validate read-only account mail history filters. */
final class EmailHistoryRequest extends FormRequest
{
    /**
     * Limit paging and filters to supported delivery history inputs.
     *
     * @return array<string, array>
     */
    public function rules(): array
    {
        return [
            'draw' => ['nullable', 'integer', 'min:0'],
            'start' => ['nullable', 'integer', 'min:0'],
            'length' => ['nullable', 'integer', 'between:1,100'],
            'search' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', Rule::in(EmailHistory::KINDS)],
            'status' => ['nullable', Rule::in(EmailHistory::STATUSES)],
        ];
    }
}
