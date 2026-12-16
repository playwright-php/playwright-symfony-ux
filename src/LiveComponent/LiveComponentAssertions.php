<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\LiveComponent;

use Playwright\Symfony\Ux\Internal\BrowserAssertions;
use Playwright\Testing\ExpectInterface;

final class LiveComponentAssertions extends BrowserAssertions
{
    /** @param \Closure(): ExpectInterface $factory */
    public function __construct(private readonly LiveComponentScope $component, \Closure $factory)
    {
        parent::__construct($factory);
    }

    public function toBeConnected(): void
    {
        $this->checkConnection($this->component, 'live');
    }

    public function toHaveProp(string $name, mixed $expected): void
    {
        $this->checkValue('prop', $name, $expected);
    }

    public function toHaveModelValue(string $name, mixed $expected): void
    {
        $this->checkValue('model', $name, $expected);
    }

    public function toBeLoading(): void
    {
        $negated = $this->consumeNegation();
        $this->checkBrowser($this->component, <<<'JS'
            ([element], { negated }) => {
                const busy = element.getAttribute('aria-busy') === 'true';
                return (busy !== negated) || (busy ? 'loading' : 'not loading');
            }
            JS, ['negated' => $negated], 'Live component on '.$this->component->getSelector().' failed the loading check');
    }

    private function checkValue(string $kind, string $name, mixed $expected): void
    {
        $negated = $this->consumeNegation();
        $predicate = <<<'JS'
            ([element], { kind, name, expected, negated }) => {
                let actual;
                if (kind === 'prop') {
                    const props = JSON.parse(element.getAttribute('data-live-props-value'));
                    if (!props || !Object.hasOwn(props, name)) return 'missing prop ' + name;
                    actual = props[name];
                } else {
                    const controller = window.Stimulus?.getControllerForElementAndIdentifier?.(element, 'live');
                    if (!controller?.component) return 'no connected Live controller on window.Stimulus';
                    actual = controller.component.getData(name);
                }
                const equals = %s;
                return (equals(actual, expected) !== negated) ||
                    'expected ' + (negated ? 'anything except ' : '') + JSON.stringify(expected) + ', got ' + JSON.stringify(actual);
            }
            JS;

        $this->checkBrowser($this->component, sprintf($predicate, self::EQUALS), compact('kind', 'name', 'expected', 'negated'),
            sprintf('Live %s "%s" on %s failed the assertion', $kind, $name, $this->component->getSelector()));
    }
}
