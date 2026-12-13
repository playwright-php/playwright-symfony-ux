<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Internal\Diagnostics;

use Playwright\Symfony\Diagnostics\KernelRequest;
use Playwright\Symfony\Diagnostics\RequestJournal;

/** Tracks which observed application and network failures a UX assertion acknowledged. */
/** @internal */
final class FailureTracker
{
    /** @var array<string, KernelRequest> */
    private array $observedFailures = [];

    /** @var array<string, KernelRequest> */
    private array $expectedFailures = [];

    public function __construct(public readonly RequestJournal $requests, public readonly ?\Playwright\Symfony\Ux\TwigComponent\ComponentJournal $components)
    {
    }

    public function observeFailure(KernelRequest $request): void
    {
        if (!in_array($request, $this->requests->since(), true)) {
            throw new \LogicException('The observed response must belong to this request journal.');
        }
        $this->observedFailures[$request->id] = $request;
    }

    public function expectFailure(KernelRequest $request): void
    {
        if (($this->observedFailures[$request->id] ?? null) !== $request) {
            throw new \LogicException('Only an observed response failure can be acknowledged.');
        }
        $this->expectedFailures[$request->id] = $request;
    }

    /** @return list<KernelRequest> */
    public function expectedFailures(): array
    {
        return array_values($this->expectedFailures);
    }

    /** @return list<KernelRequest> */
    public function unexpectedFailures(): array
    {
        return array_values(array_diff_key($this->observedFailures, $this->expectedFailures));
    }

    public function clear(): void
    {
        $this->requests->clear();
        $this->observedFailures = [];
        $this->expectedFailures = [];
    }
}
