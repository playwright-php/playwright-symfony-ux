<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Testing;

use PHPUnit\Framework\Assert;
use Playwright\Page\PageInterface;
use Playwright\Testing\AbstractExpectDecorator;
use Playwright\Testing\ExpectInterface;

/** @template T of Scope */
abstract class UxAssertions extends AbstractExpectDecorator
{
    /**
     * @internal
     *
     * @param T                           $scope
     * @param \Closure(): ExpectInterface $factory
     */
    public function __construct(protected readonly Scope $scope, \Closure $factory)
    {
        parent::__construct($factory);
    }

    private function page(): PageInterface
    {
        return $this->scope->page();
    }

    /**
     * @param array<string,mixed>                              $description
     * @param callable():array{available:bool,value:mixed,...} $observe
     */
    protected function verify(string $matcher, bool $negated, array $description, mixed $expected, callable $observe): void
    {
        $tracing = $this->page()->context()->tracing();
        $label = sprintf('expect(%s).%s%s', $this->scope->getSelector(), $negated ? 'not.' : '', $matcher);
        $tracing->group($label);
        try {
            // A missing root or runtime is never evidence for a negative value.
            $last = $this->poll(
                $observe,
                static fn (array $state) => $state['available'] && (($state['value'] === $expected) !== $negated),
            );
            $message = sprintf('%s %s within %d ms. Last observation: %s', $label, json_encode($description), $this->timeout, json_encode($last));
            if (!$last['available']) {
                Assert::fail($message.' Runtime unavailable.');
            }
            if ($negated) {
                Assert::assertNotSame($expected, $last['value'], $message);
            } else {
                Assert::assertSame($expected, $last['value'], $message);
            }
        } finally {
            $tracing->groupEnd();
        }
    }
}
