<?php

declare(strict_types=1);

namespace App\Support\Layouts;

use ReflectionClass;

/**
 * Discover publisher-provided raster previews within a registered theme.
 */
class ThemePreviews
{
    private const FILE_PATTERN = '/\A(?:icon|cover|screenshot-[a-z0-9-]+)\.(?:webp|png|jpe?g)\z/';

    /**
     * Find the theme's preview files in deterministic order.
     *
     * @param  string  $namespace
     *
     * @return array<string, string>
     */
    public function files(string $namespace): array
    {
        if (! class_exists($namespace) || ! ($source = (new ReflectionClass($namespace))->getFileName())) {
            return [];
        }

        $directory = dirname($source).DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'previews';
        if (realpath($directory) !== $directory || ! is_dir($directory)) {
            return [];
        }

        $files = [];
        foreach (scandir($directory) ?: [] as $name) {
            $path = $directory.DIRECTORY_SEPARATOR.$name;
            if (preg_match(self::FILE_PATTERN, $name) && realpath($path) === $path && is_file($path)) {
                $files[$name] = $path;
            }
        }

        return $files;
    }
}
