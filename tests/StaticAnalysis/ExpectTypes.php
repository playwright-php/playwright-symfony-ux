<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\StaticAnalysis;

use Playwright\Locator\LocatorInterface;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\LiveComponent\LiveComponentAssertions;
use Playwright\Symfony\Ux\LiveComponent\TestsLiveComponents;
use Playwright\Symfony\Ux\Stimulus\StimulusControllerAssertions;
use Playwright\Symfony\Ux\Stimulus\StimulusControllerScope;
use Playwright\Symfony\Ux\Stimulus\TestsStimulusControllers;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;
use Playwright\Testing\ExpectInterface;

use function PHPStan\Testing\assertType;

final class ExpectTypes extends PlaywrightTestCase
{
    use TestsLiveComponents;
    use TestsStimulusControllers;
    use TestsTwigComponents;

    public function verifyTwigTypes(): void
    {
        $root = $this->mount('<twig:Notice text="Saved!" />');
        assertType(LocatorInterface::class, $root);
        assertType(ExpectInterface::class, $this->expect($root->getByRole('alert')));
    }

    public function verifyStimulusTypes(StimulusControllerScope $subject): void
    {
        assertType(StimulusControllerAssertions::class, $this->expect($subject)->not()->withTimeout(100)->withPollInterval(5));
    }

    public function verifyLiveComponentTypes(): void
    {
        $counter = $this->mountLiveComponent('Counter');
        assertType(LiveComponentAssertions::class, $this->expect($counter)->not()->withTimeout(100));
        assertType(ExpectInterface::class, $this->expect($counter->getByRole('button')));
    }
}
