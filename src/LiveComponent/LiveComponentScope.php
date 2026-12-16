<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\LiveComponent;

use Playwright\Locator\LocatorDecorator;
use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;
use Playwright\Symfony\Ux\Internal\XPath;

final class LiveComponentScope extends LocatorDecorator
{
    /** @internal */
    public function __construct(LocatorInterface|PageInterface $root, string $name)
    {
        $predicate = 'contains(concat(" ", normalize-space(@data-controller), " "), " live ") and @data-live-name-value = '.XPath::literal($name);
        parent::__construct($root->locator('xpath=descendant-or-self::*['.$predicate.']'));
    }
}
