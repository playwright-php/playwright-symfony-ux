<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Testing;

use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;
use Playwright\Symfony\Ux\Stimulus\StimulusControllerAssertions;
use Playwright\Symfony\Ux\Stimulus\StimulusControllerScope;
use Playwright\Testing\ExpectInterface;

trait ExpectsUx
{
    /** @return ($subject is StimulusControllerScope ? StimulusControllerAssertions : ExpectInterface) */
    protected function expect(LocatorInterface|PageInterface $subject): ExpectInterface
    {
        if ($subject instanceof StimulusControllerScope) {
            return new StimulusControllerAssertions($subject, fn () => parent::expect($subject));
        }

        return parent::expect($subject);
    }
}
