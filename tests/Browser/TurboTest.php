<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Browser;

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\Group;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\Turbo\TestsTurbo;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

#[Group('browser')]
final class TurboTest extends PlaywrightTestCase
{
    use TestsTurbo;
    use TestsTwigComponents;

    public function testFrameLoadsItsLink(): void
    {
        $root = $this->mount('<turbo-frame id="message"><a href="/turbo/frame">Load</a></turbo-frame>');
        $frame = $this->getTurboFrame($root, 'message');

        $frame->getByRole('link', ['name' => 'Load'])->click();

        $this->expect($frame)->toBeComplete();
        $this->expect($frame)->toHaveSrc('/turbo/frame');
        $this->expect($frame)->toHaveText('Loaded');
    }

    public function testLoadingAndCompletionAreDistinctStates(): void
    {
        $root = $this->mount('<turbo-frame id="message"><a data-turbo-prefetch="false" href="/turbo/frame">Load</a></turbo-frame>');
        $frame = $this->getTurboFrame($root->page(), 'message');
        $expect = $this->expect($frame);
        $expect->not()->toBeLoading();
        $expect->not()->toBeComplete();

        // Mimic a pending Turbo prefetch so a fast response cannot hide the busy state.
        $frame->evaluate(<<<'JS'
            frame => {
                frame.addEventListener('turbo:before-fetch-request', ({ detail }) => {
                    const response = new Promise(resolve => {
                        frame.finishPrefetch = () => resolve(fetch(detail.url, detail.fetchOptions));
                    });
                    detail.fetchRequest = { response };
                }, { once: true });
            }
            JS);
        $frame->getByRole('link')->click();
        $expect->toBeLoading();
        $expect->not()->toBeComplete();
        $frame->evaluate('frame => frame.finishPrefetch()');
        $expect->toBeComplete();
        $expect->not()->toBeLoading();
    }

    public function testFrameSourceUsesTheDocumentBaseAndComparesTheEntireUrl(): void
    {
        $root = $this->mount(<<<'TWIG'
            <base href="/shop/">
            <turbo-frame id="message" disabled src="cart?step=1#items"></turbo-frame>
            TWIG);
        $frame = $this->getTurboFrame($root, 'message');
        $expect = $this->expect($frame)->withTimeout(0);
        $expect->toHaveSrc('/shop/cart?step=1#items');
        $expect->toHaveSrc('./cart?step=1#items');
        $expect->not()->toHaveSrc('https://elsewhere.example/shop/cart?step=1#items');
        $expect->not()->toHaveSrc('cart?step=1');
    }

    public function testFrameScopeIncludesTheRootAndTreatsIdsLiterally(): void
    {
        $root = $this->mount(<<<'TWIG'
            <turbo-frame id="item:1&quot;'">First</turbo-frame>
            <turbo-frame id="other">Second</turbo-frame>
            TWIG);
        $frame = $this->getTurboFrame($root->locator('turbo-frame')->first(), "item:1\"'");
        $this->expect($frame)->toHaveText('First');
        $this->expect($this->getTurboFrame($frame, 'other'))->toHaveCount(0);
    }

    public function testAssertionFollowsAReplacedFrame(): void
    {
        $root = $this->mount('<turbo-frame id="message"></turbo-frame>');
        $frame = $this->getTurboFrame($root, 'message');
        $frame->evaluate(<<<'JS'
            frame => {
                const replacement = frame.cloneNode();
                replacement.src = '/turbo/frame';
                setTimeout(() => frame.replaceWith(replacement), 50);
            }
            JS);
        $this->expect($frame)->withPollInterval(5)->toBeComplete();
        $this->expect($frame)->toHaveText('Loaded');
    }

    public function testMissingFrameCannotPassANegativeAssertion(): void
    {
        $root = $this->mount('<iframe id="message"></iframe>');
        $frame = $this->getTurboFrame($root, 'message');
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('found 0 elements');
        $this->expect($frame)->withTimeout(100)->not()->toBeLoading();
    }

    public function testMissingSourceCannotPassANegativeAssertion(): void
    {
        $root = $this->mount('<turbo-frame id="message"></turbo-frame>');
        $frame = $this->getTurboFrame($root, 'message');
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('frame has no src');
        $this->expect($frame)->withTimeout(0)->not()->toHaveSrc('/other');
    }

    public function testFormResponseStream(): void
    {
        $root = $this->mount('<form action="/turbo/stream" method="post"><button>Send</button></form><div id="messages"></div>');

        $root->getByRole('button', ['name' => 'Send'])->click();

        $this->expect($root->locator('#messages'))->toHaveText('Sent');
    }

    public function testPushedStream(): void
    {
        $root = $this->mount('<div id="messages"></div>');

        $root->page()->evaluate(
            'html => Turbo.renderStreamMessage(html)',
            '<turbo-stream action="append" target="messages"><template><p>Pushed</p></template></turbo-stream>',
        );

        $this->expect($root->locator('#messages'))->toHaveText('Pushed');
    }
}
