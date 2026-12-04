<?php

declare(strict_types=1);

namespace App\Contracts;

/** Supply remote choices for a menu driver that stores a record identifier. */
interface SearchableMenuLinkDriver extends MenuLinkDriver
{
    /**
     * Return the validated field used for the selected identifier.
     *
     * @return string
     */
    public function targetField(): string;

    /**
     * Check whether the authenticated editor may browse these choices.
     *
     * @return bool
     */
    public function selectable(): bool;

    /**
     * Find one authorized choice for displaying an existing selection.
     *
     * @param mixed $id
     *
     * @return array{id: string, text: string, state: string, warning: string|null}|null
     */
    public function selected(mixed $id): ?array;

    /**
     * Return at most twenty authorized choices using the current editor locale.
     *
     * @param string|null $term
     * @param int $page
     *
     * @return array{results: list<array{id: string, text: string, state: string, warning: string|null}>, pagination: array{more: bool}}
     */
    public function search(?string $term, int $page): array;
}
