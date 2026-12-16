<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Stimulus;

use Playwright\Locator\LocatorDecorator;
use Playwright\Locator\LocatorInterface;
use Playwright\Symfony\Ux\Internal\XPath;

final class StimulusControllerScope extends LocatorDecorator
{
    /** @internal */
    public function __construct(LocatorInterface $root, public readonly string $identifier, ?string $id = null, bool $includeRoot = true)
    {
        if ('' === $identifier || preg_match('/\s/', $identifier)) {
            throw new \InvalidArgumentException('Provide exactly one non-empty controller identifier.');
        }

        $predicate = 'contains(concat(" ", normalize-space(@data-controller), " "), '.XPath::literal(' '.$identifier.' ').')';
        if (null !== $id) {
            $predicate .= ' and @id = '.XPath::literal($id);
        }

        $axis = $includeRoot ? 'descendant-or-self' : 'descendant';
        parent::__construct($root->locator('xpath='.$axis.'::*['.$predicate.']'));
    }

    public function getStimulusController(string $identifier, ?string $id = null): self
    {
        return new self($this->element, $identifier, $id, includeRoot: false);
    }
}
