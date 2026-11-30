<?php

namespace Tests\Fixtures\WebsiteTheme;

use JobMetric\Extension\Contracts\AbstractExtension;
use JobMetric\Extension\Kernel\ExtensionCore;
use JobMetric\Form\FormBuilder;

final class AlternateTheme extends AbstractExtension
{
    public function configuration(ExtensionCore $extension): void {}

    public function form(): FormBuilder
    {
        return new FormBuilder;
    }

    public function handle(array $options = []): ?string
    {
        return null;
    }
}
