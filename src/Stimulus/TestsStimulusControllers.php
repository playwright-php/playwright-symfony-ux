<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Stimulus;

use Playwright\Locator\LocatorInterface;
use Playwright\Symfony\Ux\Testing\ExpectsUx;

trait TestsStimulusControllers
{
    use ExpectsUx;

    protected function getStimulusController(LocatorInterface $root, string $identifier, ?string $id = null): StimulusControllerScope
    {
        return new StimulusControllerScope($root, $identifier, $id);
    }
}
