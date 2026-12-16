<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Testing;

use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;
use Playwright\Symfony\Ux\LiveComponent\LiveComponentAssertions;
use Playwright\Symfony\Ux\LiveComponent\LiveComponentScope;
use Playwright\Symfony\Ux\Stimulus\StimulusControllerAssertions;
use Playwright\Symfony\Ux\Stimulus\StimulusControllerScope;
use Playwright\Symfony\Ux\Turbo\TurboFrameAssertions;
use Playwright\Symfony\Ux\Turbo\TurboFrameScope;
use Playwright\Testing\ExpectInterface;

trait ExpectsUx
{
    /**
     * @return ($subject is LiveComponentScope ? LiveComponentAssertions :
     *     ($subject is StimulusControllerScope ? StimulusControllerAssertions :
     *     ($subject is TurboFrameScope ? TurboFrameAssertions : ExpectInterface)))
     */
    protected function expect(LocatorInterface|PageInterface $subject): ExpectInterface
    {
        if ($subject instanceof LiveComponentScope) {
            return new LiveComponentAssertions($subject, fn () => parent::expect($subject));
        }
        if ($subject instanceof StimulusControllerScope) {
            return new StimulusControllerAssertions($subject, fn () => parent::expect($subject));
        }

        if ($subject instanceof TurboFrameScope) {
            return new TurboFrameAssertions($subject, fn () => parent::expect($subject));
        }

        return parent::expect($subject);
    }
}
