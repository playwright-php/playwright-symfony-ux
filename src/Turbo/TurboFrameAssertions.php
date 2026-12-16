<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Turbo;

use Playwright\Symfony\Ux\Internal\BrowserAssertions;
use Playwright\Testing\ExpectInterface;

final class TurboFrameAssertions extends BrowserAssertions
{
    /** @param \Closure(): ExpectInterface $factory */
    public function __construct(private readonly TurboFrameScope $frame, \Closure $factory)
    {
        parent::__construct($factory);
    }

    public function toBeComplete(): void
    {
        // The frame's JS complete property can be true even before the first navigation.
        $this->check(<<<'JS'
            ([frame], { negated }) => {
                const complete = frame.hasAttribute('complete') && !frame.hasAttribute('busy');
                return (complete !== negated) || (complete ? 'frame is complete' : 'frame is not complete');
            }
            JS, __FUNCTION__);
    }

    public function toBeLoading(): void
    {
        $this->check(<<<'JS'
            ([frame], { negated }) => {
                const busy = frame.hasAttribute('busy');
                return (busy !== negated) || (busy ? 'frame is busy' : 'frame is idle');
            }
            JS, __FUNCTION__);
    }

    public function toHaveSrc(string $src): void
    {
        $this->check(<<<'JS'
            ([frame], { negated, src }) => {
                const raw = frame.getAttribute('src');
                if (!raw) return 'frame has no src';
                const actual = new URL(raw, frame.baseURI).href;
                const expected = new URL(src, frame.baseURI).href;
                return ((actual === expected) !== negated) || `expected ${negated ? 'anything except ' : ''}${expected}, got ${actual}`;
            }
            JS, __FUNCTION__, $src);
    }

    private function check(string $predicate, string $matcher, ?string $src = null): void
    {
        $negated = $this->consumeNegation();
        $this->checkBrowser($this->frame, $predicate, compact('negated', 'src'), sprintf(
            'Turbo frame %s failed %s%s', $this->frame->getSelector(), $negated ? 'not.' : '', $matcher,
        ));
    }
}
