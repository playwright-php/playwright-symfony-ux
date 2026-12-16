<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Fixtures\App;

use Playwright\Symfony\PlaywrightSymfonyBundle;
use Playwright\Symfony\Ux\PlaywrightSymfonyUxBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\LiveComponent\LiveComponentBundle;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;

final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new TwigComponentBundle();
        yield new StimulusBundle();
        yield new LiveComponentBundle();
        if ('test' === $this->environment) {
            yield new PlaywrightSymfonyBundle();
            yield new PlaywrightSymfonyUxBundle();
        }
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        return dirname(__DIR__, 3).'/var/cache/'.$this->environment.(getenv('UX_REACHABLE') ? '-reachable' : '');
    }

    public function getLogDir(): string
    {
        return dirname(__DIR__, 3).'/var/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'ux-prototype-test-secret',
            'test' => 'test' === $this->environment,
            'router' => ['utf8' => true],
            'property_access' => true,
            'property_info' => true,
            'type_info' => true,
            'http_client' => true,
            'assets' => true,
            'asset_mapper' => [
                'paths' => [__DIR__.'/assets'],
                'importmap_path' => __DIR__.'/importmap.php',
                'importmap_polyfill' => false,
                ...(getenv('UX_REACHABLE') ? ['importmap_entries' => 'reachable'] : []),
                'vendor_dir' => __DIR__.'/assets/vendor',
            ],
        ]);
        $container->extension('twig', ['default_path' => __DIR__.'/templates', 'strict_variables' => true]);
        // TwigBundle skips importmap() when symfony/asset-mapper is a dev-only dependency of the
        // root package and twig-bundle is not, which is the case in this repository only.
        $container->import(dirname((string) (new \ReflectionClass(TwigBundle::class))->getFileName()).'/Resources/config/importmap.php');
        $container->extension('stimulus', [
            'controller_paths' => [__DIR__.'/assets/controllers'],
            'controllers_json' => __DIR__.'/assets/controllers.json',
        ]);
        $container->extension('twig_component', [
            'defaults' => [__NAMESPACE__.'\\Component\\' => 'components/'],
            'anonymous_template_directory' => 'components/',
        ]);
        $services = $container->services()->defaults()->autowire()->autoconfigure();
        $services->load(__NAMESPACE__.'\\Component\\', __DIR__.'/Component/')->public();
        $services->load(__NAMESPACE__.'\\Controller\\', __DIR__.'/Controller/')->public()->tag('controller.service_arguments');
        if ('test' === $this->environment) {
            $container->extension('playwright', ['enabled' => true, 'intercepted_hosts' => ['localhost'], 'debug' => false]);
        }
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        if ('test' === $this->environment) {
            $routes->import('@PlaywrightSymfonyUxBundle/config/routes.php');
            $routes->import('@LiveComponentBundle/config/routes.php')->prefix('/_components');
            $routes->import(__DIR__.'/Controller/', 'attribute');
        }
    }
}
