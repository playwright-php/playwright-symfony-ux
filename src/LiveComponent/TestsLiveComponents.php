<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\LiveComponent;

use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;
use Playwright\Symfony\Ux\Testing\ExpectsUx;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

trait TestsLiveComponents
{
    use ExpectsUx;
    use TestsTwigComponents;

    protected function getLiveComponent(LocatorInterface|PageInterface $root, string $name): LiveComponentScope
    {
        return new LiveComponentScope($root, $name);
    }

    /** @param array<string, mixed> $props */
    protected function mountLiveComponent(string $name, array $props = [], ?string $layout = null): LiveComponentScope
    {
        $root = $this->mount('{{ component(name, props) }}', ['name' => $name, 'props' => $props], $layout);

        return $this->getLiveComponent($root, $name);
    }
}
