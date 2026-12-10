<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Require confirmation of the site-wide session storage change. */
final class EnableSessionStorageRequest extends FormRequest
{
    /**
     * Require affirmative confirmation and accept no driver configuration from the client.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['confirmed' => ['required', 'accepted']];
    }

    /**
     * Return the translated acknowledgement field name.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['confirmed' => __('account-activity.storage.confirm')];
    }
}
