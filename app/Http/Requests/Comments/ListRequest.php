<?php

declare(strict_types=1);

namespace App\Http\Requests\Comments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use JobMetric\Comment\Moderation;

/** Bound the public moderation queue query parameters. */
final class ListRequest extends FormRequest
{
    public const PERIODS = [1, 7, 30, 90];

    /**
     * Validate the list filters and pagination.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'author' => ['nullable', 'string', 'max:100'],
            'period' => ['nullable', 'integer', Rule::in(self::PERIODS)],
            'source' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', Rule::in(Moderation::STATES)],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
            'length' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * Return translated names for the comment-specific filters.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'author' => __('comments.author_filter'),
            'period' => __('comments.period_filter'),
        ];
    }
}
