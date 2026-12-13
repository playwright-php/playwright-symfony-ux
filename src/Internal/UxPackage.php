<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Internal;

/** @internal */
final class UxPackage
{
    public static function assertAvailable(string $feature, string $package, string $class): void
    {
        if (!class_exists($class)) {
            throw new \LogicException(sprintf('The %s helpers require "%s". Install it in the application under test.', $feature, $package));
        }
    }
}
