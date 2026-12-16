<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Browser;

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\Group;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\Stimulus\TestsStimulusControllers;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

#[Group('browser')]
final class StimulusTest extends PlaywrightTestCase
{
    use TestsStimulusControllers;
    use TestsTwigComponents;

    public function testConnectedController(): void
    {
        $root = $this->mount('<p data-controller="greeting" data-greeting-name-value="Ada"></p>');
        $greeting = $this->getStimulusController($root->locator('p'), 'greeting');

        $this->expect($greeting)->toBeConnected();
        $this->expect($greeting)->toHaveText('Hello, Ada!');
    }

    public function testControllerConnectsAfterTheElementAppears(): void
    {
        $root = $this->mount('<p data-greeting-name-value="Ada"></p>');
        $greeting = $this->getStimulusController($root, 'greeting');
        $root->locator('p')->evaluate(<<<'JS'
            element => {
                setTimeout(() => element.dataset.controller = 'greeting', 100);
            }
            JS);

        $this->expect($greeting)->toBeConnected();
        $this->expect($greeting)->toHaveText('Hello, Ada!');
    }

    public function testUnregisteredControllerIsNotConnected(): void
    {
        $root = $this->mount('<p data-controller="missing"></p>');

        $message = $this->failure(fn () => $this->expect($this->getStimulusController($root, 'missing'))->withTimeout(200)->toBeConnected());
        self::assertStringContainsString('Stimulus controller "missing" on', $message);
        self::assertStringContainsString('is not connected after 200 ms: not connected.', $message);
    }

    public function testZeroTimeoutChecksTheCurrentStateOnce(): void
    {
        $root = $this->mount('<p data-controller="greeting missing"></p>');
        $greeting = $this->getStimulusController($root, 'greeting');
        $this->expect($greeting)->toBeConnected();
        $this->expect($greeting)->withTimeout(0)->toBeConnected();

        $message = $this->failure(fn () => $this->expect($this->getStimulusController($root, 'missing'))->withTimeout(0)->toBeConnected());
        self::assertStringContainsString('after 0 ms: not connected.', $message);
    }

    public function testPageWithoutStimulusApplication(): void
    {
        $root = $this->mount('<p data-controller="greeting"></p>', layout: '@PlaywrightSymfonyUx/empty.html.twig');

        $message = $this->failure(fn () => $this->expect($this->getStimulusController($root, 'greeting'))->withTimeout(200)->toBeConnected());
        self::assertStringContainsString('no Stimulus application on window.Stimulus.', $message);
    }

    public function testAmbiguousLocator(): void
    {
        $root = $this->mount('<p data-controller="greeting"></p><p data-controller="greeting"></p>');

        $message = $this->failure(fn () => $this->expect($this->getStimulusController($root, 'greeting'))->withTimeout(200)->toBeConnected());
        self::assertStringContainsString('found 2 elements.', $message);
    }

    private function failure(\Closure $assertion): string
    {
        try {
            $assertion();
        } catch (AssertionFailedError $failure) {
            return $failure->getMessage();
        }

        self::fail('The assertion passed.');
    }
}
