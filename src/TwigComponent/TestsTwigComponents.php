<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\TwigComponent;

use PHPUnit\Framework\Assert;
use Playwright\Symfony\Ux\Internal\Diagnostics\FailureTracker;
use Playwright\Symfony\Ux\Internal\UxPackage;
use Playwright\Symfony\Ux\Testing\UxFixtures;

trait TestsTwigComponents
{
    use UxFixtures;

    protected function components(?string $requestId = null): ComponentTree
    {
        UxPackage::assertAvailable('Twig components', 'symfony/ux-twig-component', \Symfony\UX\TwigComponent\TwigComponentBundle::class);

        return $this->uxService(ComponentJournal::class)->tree($requestId);
    }

    protected function assertComponentRendered(string $name, ?int $count = null): void
    {
        $tree = $this->components();
        $matches = $tree->all($name);
        if (null === $count) {
            Assert::assertNotEmpty($matches, 'Missing component '.$name.PHP_EOL.$tree->dump());

            return;
        }
        Assert::assertCount($count, $matches, 'Render count for '.$name.PHP_EOL.$tree->dump());
    }

    protected function assertComponentNotRendered(string $name): void
    {
        $this->assertComponentRendered($name, 0);
    }

    /** @param array<string,mixed> $props */
    protected function mountTwigComponent(string $name, array $props = [], ?string $layout = null): TwigComponentScope
    {
        UxPackage::assertAvailable('Twig components', 'symfony/ux-twig-component', \Symfony\UX\TwigComponent\TwigComponentBundle::class);
        $root = $this->mount('{{ component(name, props) }}', ['name' => $name, 'props' => $props], $layout);
        $elements = $root->locator(':scope > *');
        if (1 !== $elements->count()) {
            throw new \LogicException('A component locator requires one root element. Use mount() and components() for fragments.');
        }

        return new TwigComponentScope($elements, $this->uxService(FailureTracker::class), $this->components()->one($name));
    }
}
