<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Browser;

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\Group;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\Stimulus\TestsStimulusControllers;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

#[Group('browser')]
final class StimulusControllerTest extends PlaywrightTestCase
{
    use TestsStimulusControllers;
    use TestsTwigComponents;

    public function testExpressDelivery(): void
    {
        $root = $this->mount(<<<'TWIG'
            <div data-controller="delivery-summary" data-action="delivery:change->delivery-summary#refresh">
                <span data-delivery-summary-target="method"></span>
                <span data-delivery-summary-target="price"></span>
                <button onclick="this.dispatchEvent(new CustomEvent('delivery:change', {
                    bubbles: true, detail: { method: 'express', price: 12 }
                }))">Express</button>
            </div>
            TWIG);
        $summary = $this->getStimulusController($root, 'delivery-summary');
        $this->expect($summary)->toBeConnected();

        $summary->getByRole('button')->click();

        $this->expect($summary)->toContainText('Express delivery');
        $this->expect($summary)->toContainText('12 EUR');
        $this->expect($summary)->toHaveControllerValue('updates', 1);
    }

    public function testNestedControllerById(): void
    {
        $root = $this->mount(<<<'TWIG'
            <div data-controller="delivery-summary">
                <p data-controller="greeting"></p>
                <p id="recipient" data-controller="greeting" data-greeting-name-value="Ada"></p>
            </div>
            TWIG);
        $summary = $this->getStimulusController($root, 'delivery-summary');
        $recipient = $summary->getStimulusController('greeting', id: 'recipient');

        $this->expect($recipient)->toBeConnected();
        $this->expect($recipient)->toHaveText('Hello, Ada!');
    }

    public function testControllerById(): void
    {
        $root = $this->mount(<<<'TWIG'
            <section id="a" data-controller="delivery-summary"
                data-delivery-summary-shortcut-outlet="#copy" data-delivery-summary-updates-value="9"></section>
            <section id="b" data-controller="delivery-summary"></section>
            <div id="copy" data-controller="shortcut"></div>
            TWIG);
        $controller = $this->getStimulusController($root, 'delivery-summary', id: 'a');
        $this->expect($controller)->toBeConnected();
        $this->expect($controller)->toHaveOutletCount('shortcut', 1);
        $controller->evaluate("el => { setTimeout(() => el.removeAttribute('data-delivery-summary-shortcut-outlet'), 50); }");
        $this->expect($controller)->toHaveOutletCount('shortcut', 0);
        $this->expect($controller)->toHaveTargetCount('method', 0);
        $this->expect($controller)->toHaveControllerValue('updates', 9);
    }

    public function testCounterIncrementsExactlyOnceEvenWhenRetrying(): void
    {
        $controller = $this->getStimulusController($this->mount('<input data-controller="delivery-summary" value="html">'), 'delivery-summary');
        $expect = $this->expect($controller);
        $this->expect($controller)->toBeConnected();
        $controller->evaluate("el => { setTimeout(() => el.dataset.deliverySummaryUpdatesValue = '7', 100); }");
        $native = $this->numberOfAssertionsPerformed();
        $runtime = self::getCount();
        $expect->withPollInterval(5)->toHaveControllerValue('updates', 7);
        $expect->not()->toHaveControllerValue('updates', '7');
        $expect->toHaveValue('html');
        $expect->not()->toHaveValue('7');
        self::assertSame($runtime + 2, self::getCount());
        self::assertSame($native + 2, $this->numberOfAssertionsPerformed());
    }

    public function testDisconnectionWhileTheElementIsStillPresent(): void
    {
        $root = $this->mount('<div data-controller="delivery-summary"></div>');
        $controller = $this->getStimulusController($root, 'delivery-summary');
        $this->expect($controller)->toBeConnected();
        $controller->evaluate("() => { setTimeout(() => window.Stimulus.unload('delivery-summary'), 50); }");
        $this->expect($controller)->not()->toBeConnected();
        $this->expect($controller)->toBeAttached();
    }

    public function testNegationRequiresAnApplication(): void
    {
        $root = $this->mount('<div data-controller="unknown"></div>', layout: '@PlaywrightSymfonyUx/empty.html.twig');
        $controller = $this->getStimulusController($root, 'unknown');
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('no Stimulus application');
        $this->expect($controller)->withTimeout(0)->not()->toBeConnected();
    }

    public function testDisconnectedControllerHasNoReadableValues(): void
    {
        $controller = $this->getStimulusController($this->mount('<div data-controller="unknown"></div>'), 'unknown');
        $expect = $this->expect($controller)->withTimeout(0);
        $expect->not()->toBeConnected();
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('not connected');
        $expect->not()->toHaveControllerValue('updates', 0);
    }

    public function testTargetsRespectNestedControllerScopes(): void
    {
        $root = $this->mount(<<<'TWIG'
            <div id="cart" data-controller="shortcut delivery-summary">
                <i data-delivery-summary-target="method"></i>
                <div data-controller="delivery-summary">
                    <i data-delivery-summary-target="method"></i>
                </div>
            </div>
            TWIG);
        $cart = $this->getStimulusController($root->locator('#cart'), 'delivery-summary', id: 'cart');
        $nested = $cart->getStimulusController('delivery-summary');
        $this->expect($nested)->toBeConnected();
        $this->expect($cart)->toHaveTargetCount('method', 1);
        $this->expect($cart->locator('i'))->toHaveCount(2);
        $cart->evaluate('el => { setTimeout(() => el.firstElementChild.remove(), 50); }');
        $this->expect($cart)->toHaveTargetCount('method', 0);
        $this->expect($nested)->toHaveTargetCount('method', 1);
    }

    public function testMissingElementCannotSatisfyNegation(): void
    {
        $root = $this->mount('<div data-controller="delivery-summary-extra"></div>');
        $controller = $this->getStimulusController($root, 'delivery-summary');
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('found 0 elements');
        $this->expect($controller)->withTimeout(100)->not()->toBeConnected();
    }

    public function testObjectValuesIgnoreKeyOrderAndKeepArrayOrder(): void
    {
        $root = $this->mount(<<<'TWIG'
            <div data-controller="delivery-summary"
                data-delivery-summary-options-value='{"active":true,"prices":[1,2]}'></div>
            TWIG);
        $controller = $this->getStimulusController($root, 'delivery-summary');
        $this->expect($controller)->toHaveControllerValue('options', ['prices' => [1, 2], 'active' => true]);
        $this->expect($controller)->not()->toHaveControllerValue('options', ['active' => true, 'prices' => [2, 1]]);
    }

    public function testInvalidCountConsumesNegationAndAmbiguityFailsImmediately(): void
    {
        $root = $this->mount('<div data-controller="delivery-summary" id="a"></div><div data-controller="delivery-summary"></div>');
        $expect = $this->expect($this->getStimulusController($root, 'delivery-summary', 'a'));
        try {
            $expect->not()->toHaveTargetCount('method', -1);
            self::fail('Expected an invalid count.');
        } catch (\InvalidArgumentException $error) {
            self::assertStringContainsString('negative', $error->getMessage());
        }
        $expect->toBeConnected();
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('found 2 elements');
        $this->expect($this->getStimulusController($root, 'delivery-summary'))->not()->toBeConnected();
    }

    public function testNegativeValueWaitsForALateRootAndSurvivesItsReplacement(): void
    {
        $root = $this->mount('<div id="container"></div>');
        $controller = $this->getStimulusController($root, 'delivery-summary');
        $expect = $this->expect($controller)->withTimeout(1500)->withPollInterval(15);
        $root->evaluate(<<<'JS'
            root => {
                setTimeout(() => {
                    const el = document.createElement('div');
                    el.dataset.controller = 'delivery-summary';
                    root.append(el);
                    setTimeout(() => {
                        const replacement = el.cloneNode();
                        replacement.dataset.deliverySummaryUpdatesValue = '5';
                        el.replaceWith(replacement);
                    }, 60);
                }, 60);
            }
            JS);
        $expect->not()->toHaveControllerValue('updates', 0);
        $expect->withTimeout(0)->toHaveControllerValue('updates', 5);
        $this->expect($controller)->toBeAttached();
    }

    public function testNegationCannotTurnAnUnknownValueIntoSuccess(): void
    {
        $root = $this->mount('<div data-controller="delivery-summary"></div>');
        $controller = $this->getStimulusController($root, 'delivery-summary');
        $this->expect($controller)->toBeConnected();
        $this->expectException(\Playwright\Exception\PlaywrightException::class);
        $this->expectExceptionMessage('Unknown Stimulus Value: missing');
        $this->expect($controller)->not()->toHaveControllerValue('missing', 0);
    }

    public function testInvalidNativeMatchersLeaveNoPendingNegation(): void
    {
        $root = $this->mount('<div data-controller="delivery-summary"></div>');
        $controller = $this->getStimulusController($root, 'delivery-summary');
        $expect = $this->expect($controller);
        $expect->toBeConnected();
        try {
            $expect->not()->toHaveTitle('Invalid');
            self::fail('A scope cannot assert a page title.');
        } catch (\InvalidArgumentException $error) {
            self::assertStringContainsString('PageInterface', $error->getMessage());
        }
        $expect->toBeAttached();
    }

    public function testRuntimeAssertionRetriesAndReportsTheLastValue(): void
    {
        $root = $this->mount('<div data-controller="delivery-summary"></div>');
        $controller = $this->getStimulusController($root, 'delivery-summary');
        $this->expect($controller)->toBeConnected();
        $controller->evaluate("el => { setTimeout(() => el.dataset.deliverySummaryUpdatesValue = '7', 50); }");
        $this->expect($controller)->toHaveControllerValue('updates', 7);
        try {
            $this->expect($controller)->withTimeout(0)->toHaveControllerValue('updates', 9);
        } catch (AssertionFailedError $error) {
            self::assertStringContainsString('updates', $error->getMessage());
            self::assertStringContainsString('expected 9, got 7', $error->getMessage());

            return;
        }
        self::fail('The observed value differed from the expectation.');
    }
}
