<?php

declare(strict_types=1);

namespace App\Contracts;

/** Allow a responsive module to select the website variant for an isolated preview viewport. */
interface DeviceModulePreview
{
    /**
     * Render the module for the selected preview device.
     *
     * @param array<string, mixed> $options
     * @param string $device
     *
     * @return string|null
     */
    public function preview(array $options, string $device): ?string;
}
