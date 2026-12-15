<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\StaticAnalysis;

use Playwright\Locator\LocatorInterface;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;
use Playwright\Testing\ExpectInterface;

use function PHPStan\Testing\assertType;

final class ExpectTypes extends PlaywrightTestCase
{
    use TestsTwigComponents;

    public function verifyTwigTypes(): void
    {
        $root = $this->mount('<twig:Notice text="Saved!" />');
        assertType(LocatorInterface::class, $root);
        assertType(ExpectInterface::class, $this->expect($root->getByRole('alert')));
    }
}
