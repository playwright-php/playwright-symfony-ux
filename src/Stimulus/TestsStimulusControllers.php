<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Stimulus;

use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;
use Playwright\Testing\ExpectInterface;

trait TestsStimulusControllers
{
    protected function getStimulusController(LocatorInterface $root, string $identifier, ?string $id = null): StimulusControllerScope
    {
        if ('' === $identifier || preg_match('/\s/', $identifier)) {
            throw new \InvalidArgumentException('Provide exactly one non-empty controller identifier.');
        }

        $predicate = 'contains(concat(" ", normalize-space(@data-controller), " "), '.self::stimulusLiteral(' '.$identifier.' ').')';
        if (null !== $id) {
            $predicate .= ' and @id = '.self::stimulusLiteral($id);
        }

        return new StimulusControllerScope($root->locator('xpath=descendant-or-self::*['.$predicate.']'), $identifier);
    }

    protected function assertStimulusControllerConnected(LocatorInterface $element, string $identifier, int $timeout = 5000): void
    {
        $this->expect(new StimulusControllerScope($element, $identifier))->withTimeout($timeout)->toBeConnected();
    }

    /** @return ($subject is StimulusControllerScope ? StimulusControllerAssertions : ExpectInterface) */
    protected function expect(LocatorInterface|PageInterface $subject): ExpectInterface
    {
        if ($subject instanceof StimulusControllerScope) {
            return new StimulusControllerAssertions($subject, fn () => parent::expect($subject));
        }

        return parent::expect($subject);
    }

    private static function stimulusLiteral(string $value): string
    {
        if (!str_contains($value, "'")) {
            return "'".$value."'";
        }
        if (!str_contains($value, '"')) {
            return '"'.$value.'"';
        }

        return 'concat('.implode(', "\'", ', array_map(static fn (string $part): string => "'".$part."'", explode("'", $value))).')';
    }
}
