<?php

declare(strict_types=1);

namespace App\Support\MenuLinks;

use App\Contracts\MenuLinkDriver;
use InvalidArgumentException;
use App\MenuLinks\PostLinkDriver;
use JobMetric\Post\Facades\PostTypeRegistry;

/** Hold menu-link drivers registered by the application or extensions. */
final class MenuLinkRegistry
{
    /** @var array<string, MenuLinkDriver> */
    private array $drivers = [];

    /**
     * Register the destination or bind its shared registry.
     *
     * @param MenuLinkDriver $driver
     *
     * @return self
     * @throws InvalidArgumentException
     */
    public function register(MenuLinkDriver $driver): self
    {
        if (isset($this->drivers[$driver->key()]) || str_starts_with($driver->key(), 'post.')) {
            throw new InvalidArgumentException('Menu link driver key is reserved or already registered.');
        }

        $this->drivers[$driver->key()] = $driver;

        return $this;
    }

    /**
     * Load a registered destination by its key.
     *
     * @param string $key
     *
     * @return MenuLinkDriver
     * @throws InvalidArgumentException
     */
    public function get(string $key): MenuLinkDriver
    {
        return $this->all()[$key] ?? throw new InvalidArgumentException("Unknown menu link driver [$key].");
    }

    /**
     * Check whether a destination is available.
     *
     * @param string $key
     *
     * @return bool
     */
    public function has(string $key): bool
    {
        return isset($this->all()[$key]);
    }

    /**
     * Enumerate built-in, extension, and opted-in destinations.
     *
     * @return array<string, MenuLinkDriver>
     */
    public function all(): array
    {
        $drivers = $this->drivers;
        foreach (PostTypeRegistry::values() as $type) {
            if (PostTypeRegistry::for($type)->hasMenuLink()) {
                $driver = new PostLinkDriver($type);
                $drivers[$driver->key()] = $driver;
            }
        }

        return $drivers;
    }
}
