<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\TwigComponent;

use PHPUnit\Framework\Attributes\After;
use Playwright\Locator\LocatorInterface;
use Playwright\Symfony\Diagnostics\RequestJournal;
use Playwright\Symfony\Ux\Internal\Mount\MountDescriptor;
use Playwright\Symfony\Ux\Internal\Mount\MountRegistry;

trait TestsTwigComponents
{
    private bool $uxInitialized = false;

    /** @param array<string,mixed> $context */
    protected function mount(string $twig, array $context = [], ?string $layout = null): LocatorInterface
    {
        $id = $this->uxService(MountRegistry::class)->register(new MountDescriptor($twig, $context, $layout ?? '@PlaywrightSymfonyUx/app.html.twig'));
        $page = $this->visit('/_playwright/ux/'.$id);
        $root = $page->locator('[data-ux-mount="'.$id.'"]');
        $count = $root->count();
        $status = $this->getLastResponse()?->getStatusCode() ?? 0;
        if (1 !== $count && 200 === $status) {
            throw new \LogicException(sprintf('The layout must output {{ mount() }} exactly once. Found %d mount roots.', $count));
        }
        if (1 !== $count) {
            $journal = $this->uxService(RequestJournal::class);
            $request = $journal->match($journal->documentId($page), $status);
            throw new \RuntimeException(sprintf('UX mount failed (%s): %s', $request->status, $request->exception->message ?? 'No mount root found.'));
        }

        return $root;
    }

    /**
     * @template T of object
     *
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

    /** Clear before the base tearDown() closes the browser and kernel, also on failure. */
    #[After(1)]
    protected function clearUx(): void
    {
        $initialized = $this->uxInitialized;
        $this->uxInitialized = false;
        if (!$initialized || null === static::$kernel) {
            return;
        }
        $registry = static::getContainer()->get(MountRegistry::class);
        if ($registry instanceof MountRegistry) {
            $registry->clear();
        }
    }
}
