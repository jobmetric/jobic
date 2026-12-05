<?php

declare(strict_types=1);

namespace App\CustomFields\IconPicker;

use Closure;
use JobMetric\CustomField\Contracts\FieldContract;
use JobMetric\CustomField\Core\BaseCustomField;

/** Register a reusable picker for the local Jobic icon catalog. */
final class IconPicker extends BaseCustomField implements FieldContract
{
    /**
     * Initialize the default validation for forms using this field.
     *
     * @return void
     */
    public function __construct()
    {
        $this->validation(['nullable']);
    }

    /**
     * Return the field identifier used by declarative forms.
     *
     * @return string
     */
    public static function type(): string
    {
        return 'icon_picker';
    }

    /**
     * Enumerate the identifiers in the generated local icon catalog.
     *
     * @return list<string>
     */
    public static function icons(): array
    {
        static $icons;

        if ($icons === null) {
            $path = public_path('icons/picker-catalog.json');
            $groups = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
            $icons = array_column(array_merge([], ...array_values($groups ?: [])), 0);
        }

        return $icons;
    }

    /**
     * Read one trusted glyph for inline rendering, including sandboxed previews.
     *
     * @param string $name
     *
     * @return string|null
     */
    public static function glyph(string $name): ?string
    {
        if (! preg_match('/\A[a-z0-9-]+\z/', $name)) {
            return null;
        }

        static $sprite;
        $path = public_path('icons/picker-sprite.svg');
        $sprite ??= is_file($path) ? (string) file_get_contents($path) : '';

        return preg_match('/<symbol id="'.preg_quote($name, '/').'"\s[^>]*>(.*?)<\/symbol>/s', $sprite, $parts)
            ? $parts[1] : null;
    }

    /**
     * Decode a catalog identifier and its optional six-digit color.
     *
     * @param mixed $value
     *
     * @return array{name: string, color: string|null}|null
     */
    public static function selection(mixed $value): ?array
    {
        if (! is_string($value) || ! preg_match('/\A([a-z0-9-]+)(?::(#[0-9a-fA-F]{6}))?\z/', $value, $parts)
            || ! in_array($parts[1], self::icons(), true)) {
            return null;
        }

        return ['name' => $parts[1], 'color' => isset($parts[2]) ? strtolower($parts[2]) : null];
    }

    /**
     * Apply caller validation while requiring an icon from the local catalog.
     *
     * @param array<int, mixed>|string $validation
     *
     * @return static
     */
    public function validation(array|string $validation): static
    {
        $rules = is_string($validation) ? explode('|', $validation) : $validation;

        return parent::validation([...$rules, 'bail', 'string', 'max:120',
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (self::selection($value) === null) {
                    $fail(__('icon_picker.invalid'));
                }
            },
        ]);
    }
}
