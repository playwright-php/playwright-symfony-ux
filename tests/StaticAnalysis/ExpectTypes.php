<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\StaticAnalysis;

use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\Testing\UxFixtures;
use Playwright\Testing\ExpectInterface;

use function PHPStan\Testing\assertType;

final class ExpectTypes extends PlaywrightTestCase
{
    use UxFixtures;

    public function verifyTwigTypes(\Playwright\Symfony\Ux\TwigComponent\TwigComponentScope $scope): void
    {
        assertType(\Playwright\Symfony\Ux\TwigComponent\TwigComponentAssertions::class, $this->expect($scope)->withTimeout(0)->not());
        assertType(ExpectInterface::class, $this->expect($scope->first()));
    }
}
