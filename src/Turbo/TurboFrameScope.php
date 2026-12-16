<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Turbo;

use Playwright\Locator\LocatorDecorator;
use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;
use Playwright\Symfony\Ux\Internal\XPath;

final class TurboFrameScope extends LocatorDecorator
{
    /** @internal */
    public function __construct(PageInterface|LocatorInterface $root, string $id)
    {
        if ('' === $id) {
            throw new \InvalidArgumentException('Provide a non-empty Turbo Frame ID.');
        }

        parent::__construct($root->locator('xpath=descendant-or-self::turbo-frame[@id = '.XPath::literal($id).']'));
    }
}
