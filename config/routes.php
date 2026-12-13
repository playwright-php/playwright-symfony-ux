<?php

declare(strict_types=1);

use Playwright\Symfony\Ux\Internal\Mount\MountController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('_playwright_ux_mount', '/_playwright/ux/{id}')
        ->controller(MountController::class)
        ->methods(['GET'])
        ->requirements(['id' => '[a-f0-9]{32}']);
};
