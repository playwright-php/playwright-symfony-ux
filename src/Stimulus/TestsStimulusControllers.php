<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Stimulus;

use PHPUnit\Framework\Assert;
use Playwright\Assertions\Poll;
use Playwright\Locator\LocatorInterface;

trait TestsStimulusControllers
{
    /**
     * Waits until Stimulus connects the controller on the element. The DOM cannot tell:
     * an element carries its data-controller attribute before Stimulus connects it.
     *
     * The application must be exposed as window.Stimulus.
     */
    protected function assertStimulusControllerConnected(LocatorInterface $element, string $identifier, int $timeout = 5000): void
    {
        $state = Poll::until(
            $timeout,
            static fn (): mixed => $element->evaluateAll(<<<'JS'
                (elements, identifier) => {
                    if (elements.length !== 1) return `found ${elements.length} elements`;
                    if (typeof window.Stimulus?.getControllerForElementAndIdentifier !== 'function') return 'no Stimulus application on window.Stimulus';
                    return window.Stimulus.getControllerForElementAndIdentifier(elements[0], identifier) ? 'connected' : 'not connected';
                }
                JS, $identifier),
            static fn (mixed $state): bool => 'connected' === $state,
        );

        Assert::assertSame('connected', $state, sprintf(
            'Stimulus controller "%s" on %s is not connected after %d ms: %s.',
            $identifier,
            $element->getSelector(),
            $timeout,
            is_string($state) ? $state : get_debug_type($state),
        ));
    }
}
