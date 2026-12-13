<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Testing;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\PostCondition;
use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;
use Playwright\Symfony\Ux\Internal\BridgeAssets;
use Playwright\Symfony\Ux\Internal\Diagnostics\FailureTracker;
use Playwright\Symfony\Ux\Internal\Diagnostics\FrontendHealth;
use Playwright\Symfony\Ux\Internal\Mount\MountDescriptor;
use Playwright\Symfony\Ux\Internal\Mount\MountRegistry;
use Playwright\Symfony\Ux\TwigComponent\TwigComponentAssertions;
use Playwright\Symfony\Ux\TwigComponent\TwigComponentScope;
use Playwright\Testing\ExpectInterface;

trait UxFixtures
{
    private bool $uxStarted = false;

    private bool $uxInitialized = false;
    private ?FrontendHealth $uxHealth = null;

    protected static function createPlaywrightClient(): \Playwright\Symfony\Client\PlaywrightKernelClient
    {
        $client = parent::createPlaywrightClient();
        $client->context()?->addInitScript(BridgeAssets::script());

        return $client;
    }

    /**
     * @return ($subject is TwigComponentScope ? TwigComponentAssertions :
     *     ExpectInterface)
     */
    protected function expect(LocatorInterface|PageInterface $subject): ExpectInterface
    {
        if ($subject instanceof TwigComponentScope) {
            return new TwigComponentAssertions($subject, fn () => parent::expect($subject));
        }

        return parent::expect($subject);
    }

    protected function visit(string $path): PageInterface
    {
        $journal = $this->uxService(FailureTracker::class);
        $this->uxHealth?->captureRuntimeErrors();
        $this->uxHealth ??= new FrontendHealth($this->getPage(), $journal);
        $this->uxStarted = true;

        return parent::visit($path);
    }

    /** @param array<string,mixed> $context */
    protected function mount(string $twig, array $context = [], ?string $layout = null): LocatorInterface
    {
        $id = $this->uxService(MountRegistry::class)->register(new MountDescriptor($twig, $context, $layout ?? '@PlaywrightSymfonyUx/app.html.twig'));
        $page = $this->visit('/_playwright/ux/'.$id);
        $root = $page->locator('[data-ux-mount="'.$id.'"]');
        $count = $root->count();
        if (1 !== $count && 200 === $this->getLastResponse()?->getStatusCode()) {
            throw new \LogicException(sprintf('The layout must output {{ mount() }} exactly once. Found %d mount roots.', $count));
        }
        if (1 !== $count) {
            $journal = $this->uxService(FailureTracker::class);
            $request = $journal->requests->match($journal->requests->documentId($page), $this->getLastResponse()?->getStatusCode() ?? 0);
            if ($request->status >= 400) {
                // Report this exact failure here instead of duplicating it at teardown.
                $journal->observeFailure($request);
                $journal->expectFailure($request);
            }
            throw new \RuntimeException(sprintf('UX mount failed (%s): %s', $request->status, $request->exception->message ?? 'No mount root found.'));
        }

        return $root;
    }

    /** @template T of object
     * @param class-string<T> $id
     *
     * @return T
     */
    private function uxService(string $id): object
    {
        static::getPlaywrightClient();
        $service = static::getContainer()->get($id);
        if (!$service instanceof $id) {
            throw new \LogicException('Missing UX service '.$id.'. Register PlaywrightSymfonyUxBundle in test.');
        }
        $this->uxInitialized = true;

        return $service;
    }

    /** Check while the browser is alive; failures still run PHPUnit's teardown hooks. */
    #[PostCondition]
    protected function assertUxFrontendHealth(): void
    {
        if ($this->uxStarted) {
            Assert::assertSame([], $this->uxHealth?->issues() ?? [], 'Unexpected browser errors in the UX fixture.');
        }
    }

    /** Clear before the base tearDown() closes the browser and kernel, also on failure. */
    #[After(1)]
    protected function clearUx(): void
    {
        $initialized = $this->uxInitialized;
        $this->uxStarted = false;

        $this->uxInitialized = false;
        $this->uxHealth = null;
        if (!$initialized || null === static::$kernel) {
            return;
        }
        foreach ([MountRegistry::class, FailureTracker::class] as $id) {
            $service = static::getContainer()->get($id);
            if (!$service instanceof $id) {
                throw new \LogicException('Missing UX service '.$id.'. Register PlaywrightSymfonyUxBundle in test.');
            }
            $service->clear();
        }
    }
}
