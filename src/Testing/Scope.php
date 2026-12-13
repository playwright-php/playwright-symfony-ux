<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Testing;

use PHPUnit\Framework\Assert;
use Playwright\Assertions\Poll;
use Playwright\Locator\LocatorDecorator;
use Playwright\Locator\LocatorInterface;
use Playwright\Symfony\Ux\Internal\Diagnostics\FailureTracker;

/** A composable UX scope; leaf actions and locators remain native Playwright. */
abstract class Scope extends LocatorDecorator
{
    public function __construct(LocatorInterface $element, protected readonly FailureTracker $journal, private readonly ?self $parent = null)
    {
        parent::__construct($element);
    }

    protected function root(int $timeout = 5000): LocatorInterface
    {
        if (Poll::until($timeout, $this->available(...), static fn (bool $present) => $present)) {
            return $this->element;
        }

        throw new \RuntimeException('UX scope did not appear: '.$this->element->getSelector());
    }

    /** Exactly one matching DOM root, including hidden elements; no connection guarantee. */
    public function assertPresent(int $timeout = 5000): void
    {
        $this->assertPresence(true, $timeout);
    }

    /** No matching DOM root. This does not assert a history of disconnection. */
    public function assertAbsent(int $timeout = 5000): void
    {
        $this->assertPresence(false, $timeout);
    }

    private function assertPresence(bool $expected, int $timeout): void
    {
        $present = Poll::until($timeout, $this->available(...), static fn (bool $present) => $expected === $present);
        Assert::assertSame($expected, $present, 'Expected UX scope to be '.($expected ? 'present' : 'absent').': '.$this->element->getSelector());
    }

    /** @internal */
    public function available(): bool
    {
        if (null !== $this->parent && !$this->parent->available()) {
            return false;
        }
        $count = $this->element->count();
        if ($count > 1) {
            throw new \InvalidArgumentException('Ambiguous UX scope: '.$count.' matches for '.$this->element->getSelector().'. Narrow the parent scope or supply an instance id.');
        }

        return 1 === $count;
    }
}
