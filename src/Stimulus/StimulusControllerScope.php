<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Stimulus;

use Playwright\Locator\LocatorDecorator;
use Playwright\Locator\LocatorInterface;

final class StimulusControllerScope extends LocatorDecorator
{
    /** @internal */
    public function __construct(LocatorInterface $element, public readonly string $identifier)
    {
        parent::__construct($element);
    }
}
