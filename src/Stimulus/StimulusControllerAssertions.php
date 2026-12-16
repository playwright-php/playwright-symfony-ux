<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Stimulus;

use Playwright\Symfony\Ux\Internal\BrowserAssertions;
use Playwright\Testing\ExpectInterface;

final class StimulusControllerAssertions extends BrowserAssertions
{
    // One predicate for the browser wait and the single diagnostic observation.
    private const CHECK = <<<'JS'
        (elements, { identifier, kind, name, expected, negated }) => {
            if (typeof window.Stimulus?.getControllerForElementAndIdentifier !== 'function')
                return 'no Stimulus application on window.Stimulus';
            const controller = window.Stimulus.getControllerForElementAndIdentifier(elements[0], identifier);
            if (!controller) return 'not connected';

            const key = kind === 'Outlets'
                ? name.replace(/--/g, '-').replace(/__/g, '_').replace(/[_-]([a-z0-9])/g, (_, c) => c.toUpperCase())
                : name;
            const property = key + kind;
            if (!(property in controller)) throw new Error(`Unknown Stimulus ${kind}: ${name}`);
            const actual = kind === 'Value' ? controller[property] : controller[property].length;
            const equals = %s;
            return (equals(actual, expected) !== negated) ||
                `${property} expected ${negated ? 'anything except ' : ''}${JSON.stringify(expected)}, got ${JSON.stringify(actual)}`;
        }
        JS;

    /** @param \Closure(): ExpectInterface $factory */
    public function __construct(private readonly StimulusControllerScope $controller, \Closure $factory)
    {
        parent::__construct($factory);
    }

    public function toBeConnected(): void
    {
        $this->checkConnection($this->controller, $this->controller->identifier);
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
        $this->checkBrowser(
            $this->controller,
            sprintf(self::CHECK, self::EQUALS),
            $args,
            sprintf('Stimulus controller "%s" on %s failed the assertion', $identifier, $this->controller->getSelector()),
        );
    }
}
