<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\TwigComponent;

use Playwright\Locator\LocatorInterface;
use Playwright\Symfony\Ux\Internal\Diagnostics\FailureTracker;
use Playwright\Symfony\Ux\Testing\Scope;

final class TwigComponentScope extends Scope
{
    public function __construct(LocatorInterface $element, FailureTracker $journal, private readonly ComponentRender $snapshot)
    {
        parent::__construct($element, $journal);
    }

    public function render(): ComponentRender
    {
        return $this->snapshot;
    }
}
