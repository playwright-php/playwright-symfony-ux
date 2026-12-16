<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Internal;

use PHPUnit\Framework\Assert;
use Playwright\Exception\PlaywrightException;
use Playwright\Locator\LocatorInterface;
use Playwright\Testing\AbstractExpectDecorator;

/** @internal */
abstract class BrowserAssertions extends AbstractExpectDecorator
{
    protected const EQUALS = <<<'JS'
        function equals(a, b) {
            return a === b || (
                a !== null && b !== null && typeof a === 'object' && typeof b === 'object'
                && Array.isArray(a) === Array.isArray(b) && Object.keys(a).length === Object.keys(b).length
                && Object.keys(a).every(k => Object.hasOwn(b, k) && equals(a[k], b[k]))
            );
        }
        JS;

    private int|string $polling = 'raf';

    public function withPollInterval(int $pollIntervalMs): static
    {
        parent::withPollInterval($pollIntervalMs);
        $this->polling = $pollIntervalMs;

        return $this;
    }

    protected function checkConnection(LocatorInterface $locator, string $identifier): void
    {
        $negated = $this->consumeNegation();
        $this->checkBrowser($locator, <<<'JS'
            (elements, { identifier, negated }) => {
                if (typeof window.Stimulus?.getControllerForElementAndIdentifier !== 'function')
                    return 'no Stimulus application on window.Stimulus';
                const controller = window.Stimulus.getControllerForElementAndIdentifier(elements[0], identifier);
                return (!!controller !== negated) || (controller ? 'connected' : 'not connected');
            }
            JS, compact('identifier', 'negated'), sprintf('Stimulus controller "%s" on %s %s', $identifier, $locator->getSelector(), $negated ? 'is still connected' : 'is not connected'));
    }

    /**
     * The browser predicate returns true on success or a diagnostic string on failure.
     *
     * @param array<string, mixed> $args
     */
    protected function checkBrowser(LocatorInterface $locator, string $predicate, array $args, string $description): void
    {
        // A zero Playwright timeout disables the deadline. Here it means check once.
        if ($this->timeout > 0) {
            try {
                $locator->waitForFunction('(el, args) => ('.$predicate.')([el], args) === true', $args, [
                    'timeout' => $this->timeout,
                    'polling' => $this->polling,
                ]);
                $state = true;
            } catch (PlaywrightException $error) {
                // A later observation may explain the failure, but cannot undo it.
            }
        }
        $state ??= $locator->evaluateAll(
            '(elements, args) => elements.length === 1 ? ('.$predicate.')(elements, args) : `found ${elements.length} elements`',
            $args,
        );
        if (isset($error) && true === $state) {
            throw $error;
        }

        Assert::assertTrue(true === $state, sprintf(
            '%s after %d ms: %s.%s',
            $description,
            $this->timeout,
            is_string($state) ? $state : get_debug_type($state),
            isset($error) ? "\n".$error->getMessage() : '',
        ));
    }
}
