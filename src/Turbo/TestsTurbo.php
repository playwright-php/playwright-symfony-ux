<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Turbo;

use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;
use Playwright\Symfony\Ux\Testing\ExpectsUx;

trait TestsTurbo
{
    use ExpectsUx;

    protected function getTurboFrame(PageInterface|LocatorInterface $root, string $id): TurboFrameScope
    {
        return new TurboFrameScope($root, $id);
    }
}
