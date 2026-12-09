<?php

declare(strict_types=1);

namespace App\Http\Requests\Comments;

use Illuminate\Foundation\Http\FormRequest;

/** Validate the plain text submitted by the signed-in reader. */
final class SubmitRequest extends FormRequest
{
    /**
     * Bound the public comment body.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['text' => ['required', 'string', 'min:2', 'max:4000']];
    }
}
