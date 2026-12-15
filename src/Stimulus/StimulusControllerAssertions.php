<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Stimulus;

use PHPUnit\Framework\Assert;
use Playwright\Exception\PlaywrightException;
use Playwright\Testing\AbstractExpectDecorator;
use Playwright\Testing\ExpectInterface;

final class StimulusControllerAssertions extends AbstractExpectDecorator
{
    // One predicate for the browser wait and the single diagnostic observation.
    private const CHECK = <<<'JS'
        (elements, { identifier, kind, name, expected, negated }) => {
            if (elements.length !== 1) return `found ${elements.length} elements`;
            if (typeof window.Stimulus?.getControllerForElementAndIdentifier !== 'function')
                return 'no Stimulus application on window.Stimulus';
            const controller = window.Stimulus.getControllerForElementAndIdentifier(elements[0], identifier);
            if (kind === 'connection') return (!!controller !== negated) || (controller ? 'connected' : 'not connected');
            if (!controller) return 'not connected';

            const key = kind === 'Outlets'
                ? name.replace(/--/g, '-').replace(/__/g, '_').replace(/[_-]([a-z0-9])/g, (_, c) => c.toUpperCase())
                : name;
            const property = key + kind;
            if (!(property in controller)) throw new Error(`Unknown Stimulus ${kind}: ${name}`);
            const actual = kind === 'Value' ? controller[property] : controller[property].length;
            const equals = (a, b) => a === b || (
                a !== null && b !== null && typeof a === 'object' && typeof b === 'object'
                && Array.isArray(a) === Array.isArray(b) && Object.keys(a).length === Object.keys(b).length
                && Object.keys(a).every(k => Object.hasOwn(b, k) && equals(a[k], b[k]))
            );
            return (equals(actual, expected) !== negated) ||
                `${property} expected ${negated ? 'anything except ' : ''}${JSON.stringify(expected)}, got ${JSON.stringify(actual)}`;
        }
        JS;

    private int|string $polling = 'raf';

    /** @param \Closure(): ExpectInterface $factory */
    public function __construct(private readonly StimulusControllerScope $controller, \Closure $factory)
    {
        parent::__construct($factory);
    }

    public function withPollInterval(int $pollIntervalMs): static
    {
        parent::withPollInterval($pollIntervalMs);
        $this->polling = $pollIntervalMs;

        return $this;
    }

    public function toBeConnected(): void
    {
        $this->check('connection', '', true);
    }

    public function toHaveControllerValue(string $name, mixed $expected): void
    {
        $this->check('Value', $name, $expected);
    }

    public function toHaveTargetCount(string $name, int $expected): void
    {
        $this->check('Targets', $name, $expected);
    }

    public function toHaveOutletCount(string $identifier, int $expected): void
    {
        $this->check('Outlets', $identifier, $expected);
    }

    private function check(string $kind, string $name, mixed $expected): void
    {
        $negated = $this->consumeNegation();
        if (in_array($kind, ['Targets', 'Outlets'], true) && is_int($expected) && $expected < 0) {
            throw new \InvalidArgumentException('Expected count must not be negative.');
        }

        $identifier = $this->controller->identifier;
        $args = compact('identifier', 'kind', 'name', 'expected', 'negated');
        // A zero Playwright timeout disables the deadline. Here it means check once.
        if ($this->timeout > 0) {
            try {
                $this->controller->waitForFunction('(el, args) => ('.self::CHECK.')([el], args) === true', $args, [
                    'timeout' => $this->timeout,
                    'polling' => $this->polling,
                ]);
                $state = true;
            } catch (PlaywrightException $error) {
                // A later observation may explain the failure, but cannot undo it.
            }
        }
        $state ??= $this->controller->evaluateAll(self::CHECK, $args);
        if (isset($error) && true === $state) {
            throw $error;
        }

        Assert::assertTrue(true === $state, sprintf(
            'Stimulus controller "%s" on %s %s after %d ms: %s.%s',
            $identifier,
            $this->controller->getSelector(),
            'connection' === $kind && !$negated ? 'is not connected' : 'failed the assertion',
            $this->timeout,
            is_string($state) ? $state : get_debug_type($state),
            isset($error) ? "\n".$error->getMessage() : '',
        ));
    }
}
