<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux;

use Playwright\Symfony\Diagnostics\RequestJournal;
use Playwright\Symfony\Ux\Internal\Diagnostics\FailureTracker;
use Playwright\Symfony\Ux\Internal\Mount\MountController;
use Playwright\Symfony\Ux\Internal\Mount\MountExtension;
use Playwright\Symfony\Ux\Internal\Mount\MountRegistry;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class PlaywrightSymfonyUxBundle extends AbstractBundle implements CompilerPassInterface
{
    public function getPath(): string
    {
        return dirname(__DIR__);
    }

    /** @param array<string, mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();
        $services->set(MountExtension::class)->tag('twig.extension');
        $services->set(MountRegistry::class)->public();
        $services->set(FailureTracker::class)
            ->args([service(RequestJournal::class)])
            ->public();
        $services->set(MountController::class)
            ->args([service(MountRegistry::class), service('twig')])
            ->public();
    }

    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass($this);
    }

    /** Checks what the bundle needs rather than the environment name. */
    public function process(ContainerBuilder $container): void
    {
        if (!$container->has(RequestJournal::class)) {
            throw new \LogicException('PlaywrightSymfonyUxBundle needs the request journal of PlaywrightSymfonyBundle: register both bundles in the "test" environment, with "playwright.enabled" left on.');
        }
        if (!$container->has('test.service_container')) {
            throw new \LogicException('PlaywrightSymfonyUxBundle needs the test container: set "framework.test" to true in the environment that registers it.');
        }
    }
}
