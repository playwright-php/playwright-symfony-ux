<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux;

use Playwright\Symfony\Diagnostics\RequestJournal;
use Playwright\Symfony\Ux\Internal\Diagnostics\FailureTracker;
use Playwright\Symfony\Ux\Internal\Mount\MountController;
use Playwright\Symfony\Ux\Internal\Mount\MountRegistry;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class PlaywrightSymfonyUxBundle extends Bundle
{
    public function getPath(): string
    {
        return dirname(__DIR__);
    }

    public function build(ContainerBuilder $container): void
    {
        if ('test' !== $container->getParameter('kernel.environment')) {
            throw new \LogicException('Register PlaywrightSymfonyUxBundle only in the test environment.');
        }

        $container->register(Internal\Mount\MountExtension::class)->addTag('twig.extension');
        $container->register(MountRegistry::class)->setPublic(true);
        $container->register(FailureTracker::class)
            ->setArguments([new Reference(RequestJournal::class)])
            ->setPublic(true);
        $container->register(MountController::class)
            ->setArguments([new Reference(MountRegistry::class), new Reference('twig')])
            ->setPublic(true);
    }
}
