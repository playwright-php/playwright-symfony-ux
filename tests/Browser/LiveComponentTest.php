<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Browser;

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\Group;
use Playwright\Exception\PlaywrightException;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\LiveComponent\TestsLiveComponents;

#[Group('browser')]
final class LiveComponentTest extends PlaywrightTestCase
{
    use TestsLiveComponents;

    public function testActionRendersTheComponentAgain(): void
    {
        $counter = $this->mountLiveComponent('Counter', ['count' => 1]);
        $this->expect($counter)->toBeConnected();

        $counter->getByRole('button', ['name' => 'Add one'])->click();

        $this->expect($counter)->toHaveProp('count', 2);
        $this->expect($counter)->not()->toHaveProp('count', '2');
        $this->expect($counter)->toContainText('Count: 2');
        $this->expect($counter)->not()->toBeLoading();
    }

    public function testLiveClearsTheLoadingStateAfterAnAction(): void
    {
        $counter = $this->mountLiveComponent('Counter');
        $this->expect($counter)->toBeConnected();
        // A fast response can finish before click() returns. Observe when Live clears the flag.
        $counter->evaluate(<<<'JS'
            el => {
                const observer = new MutationObserver(records => {
                    if (records.some(record => record.oldValue === 'true')) {
                        observer.disconnect();
                        el.wasBusy = true;
                    }
                });
                observer.observe(el, { attributeFilter: ['aria-busy'], attributeOldValue: true });
            }
            JS);

        $counter->getByRole('button')->click();

        $this->expect($counter)->toHaveProp('count', 1);
        $this->expect($counter)->not()->toBeLoading();
        self::assertTrue($counter->evaluate('el => el.wasBusy'));
    }

    public function testLocalModelDiffersFromTheRenderedPropAndTheInput(): void
    {
        $root = $this->mount('<twig:Counter />');
        $counter = $this->getLiveComponent($root, 'Counter');
        $this->expect($counter)->toBeConnected();
        $name = $counter->getByRole('textbox');

        $name->fill('Ada');

        $this->expect($counter)->toHaveModelValue('name', 'Ada');
        $this->expect($counter)->toHaveProp('name', '');

        // Changing the DOM without dispatching an input event leaves Live's model intact.
        $name->evaluate("el => el.value = 'Grace'");
        $this->expect($name)->toHaveValue('Grace');
        $this->expect($counter)->withTimeout(0)->toHaveModelValue('name', 'Ada');

        $name->fill('Jo');
        $counter->getByRole('button')->click();
        $this->expect($counter)->toHaveProp('name', 'Jo');
    }

    public function testLocatorMatchesTheRootAndCanBeNarrowedToOneInstance(): void
    {
        $root = $this->mount('<twig:Counter /><section><twig:Counter :count="3" /></section>');
        $this->expect($this->getLiveComponent($root->page(), 'Counter'))->toHaveCount(2);
        $counter = $this->getLiveComponent($root->locator('section'), 'Counter');
        $this->expect($counter)->toHaveProp('count', 3);
        $this->expect($this->getLiveComponent($counter, 'Counter'))->toHaveProp('count', 3);
    }

    public function testLoadingAndPropsFollowAReplacementWithoutStimulus(): void
    {
        $counter = $this->mountLiveComponent('Counter', layout: '@PlaywrightSymfonyUx/empty.html.twig');
        $counter->evaluate("el => el.setAttribute('aria-busy', 'true')");
        $this->expect($counter)->toBeLoading();
        $counter->evaluate(<<<'JS'
            el => {
                setTimeout(() => {
                    const replacement = el.cloneNode();
                    replacement.dataset.livePropsValue = JSON.stringify({ count: 5 });
                    replacement.removeAttribute('aria-busy');
                    el.replaceWith(replacement);
                }, 75);
            }
            JS);

        $this->expect($counter)->withPollInterval(10)->not()->toHaveProp('count', 0);
        $this->expect($counter)->withTimeout(0)->toHaveProp('count', 5);
        $this->expect($counter)->not()->toBeLoading();
    }

    public function testMissingComponentCannotPassANegatedLoadingCheck(): void
    {
        $root = $this->mount('<p>No component</p>');
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('found 0 elements');
        $this->expect($this->getLiveComponent($root, 'Counter'))->withTimeout(100)->not()->toBeLoading();
    }

    public function testUnknownPropCannotPassANegatedAssertion(): void
    {
        $counter = $this->mountLiveComponent('Counter');
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('missing prop unknown');
        $this->expect($counter)->withTimeout(0)->not()->toHaveProp('unknown', null);
    }

    public function testUnknownModelCannotPassANegatedAssertion(): void
    {
        $counter = $this->mountLiveComponent('Counter');
        $this->expect($counter)->toBeConnected();
        $this->expectException(PlaywrightException::class);
        $this->expectExceptionMessage('Invalid model "unknown"');
        $this->expect($counter)->withTimeout(100)->not()->toHaveModelValue('unknown', '');
    }

    public function testDisconnectedModelCannotPassANegatedAssertion(): void
    {
        $counter = $this->mountLiveComponent('Counter', layout: '@PlaywrightSymfonyUx/empty.html.twig');
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('no connected Live controller');
        $this->expect($counter)->withTimeout(0)->not()->toHaveModelValue('name', '');
    }
}
