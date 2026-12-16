<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\StaticAnalysis;

use Playwright\Page\PageInterface;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\Stimulus\StimulusControllerAssertions;
use Playwright\Symfony\Ux\Stimulus\TestsStimulusControllers;
use Playwright\Symfony\Ux\Turbo\TestsTurbo;
use Playwright\Symfony\Ux\Turbo\TurboFrameAssertions;
use Playwright\Testing\ExpectInterface;

use function PHPStan\Testing\assertType;

final class TurboExpectTypes extends PlaywrightTestCase
{
    use TestsStimulusControllers;
    use TestsTurbo;

    public function verifyFrameTypes(PageInterface $page): void
    {
        $frame = $this->getTurboFrame($page, 'message');
        assertType(TurboFrameAssertions::class, $this->expect($frame)->not()->withTimeout(500)->withPollInterval(10));
        assertType(ExpectInterface::class, $this->expect($frame->getByRole('link')));
        assertType(StimulusControllerAssertions::class, $this->expect($this->getStimulusController($frame, 'greeting')));
    }
}
