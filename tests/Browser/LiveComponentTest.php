<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Browser;

use PHPUnit\Framework\Attributes\Group;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\Stimulus\TestsStimulusControllers;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

#[Group('browser')]
final class LiveComponentTest extends PlaywrightTestCase
{
    use TestsStimulusControllers;
    use TestsTwigComponents;

    public function testActionRendersTheComponentAgain(): void
    {
        $root = $this->mount('<twig:Counter />');
        $counter = $root->locator('[data-controller~="live"]');
        $this->assertStimulusControllerConnected($counter, 'live');

        $counter->getByRole('button', ['name' => 'Add one'])->click();

        $this->expect($counter)->toContainText('Count: 1');
        $this->expect($counter)->not()->toHaveAttribute('aria-busy', 'true');
        $props = json_decode((string) $counter->getAttribute('data-live-props-value'), true);
        self::assertIsArray($props);
        self::assertSame(1, $props['count'] ?? null);
    }
}
