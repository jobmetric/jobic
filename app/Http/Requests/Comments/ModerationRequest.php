<?php

declare(strict_types=1);

namespace App\Http\Requests\Comments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use JobMetric\Comment\Moderation;

/** Validate a single or atomic group moderation command. */
final class ModerationRequest extends FormRequest
{
    /**
     * Constrain the transition and bound the number of records.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'state' => ['required', Rule::in(Moderation::STATES)],
            'items' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'items.*' => ['required', 'array:id,version'],
            'items.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.version' => ['required', 'integer', 'min:0'],
        ];
    }
}
