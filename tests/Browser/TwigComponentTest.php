<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Browser;

use PHPUnit\Framework\Attributes\Group;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

#[Group('browser')]
final class TwigComponentTest extends PlaywrightTestCase
{
    use TestsTwigComponents;

    public function testNestedComponents(): void
    {
        $root = $this->mount('<twig:Notice :text="message" />', ['message' => ' Saved! ']);
        $alert = $root->getByRole('alert');

        $this->expect($alert)->toBeVisible();
        $this->expect($alert)->toHaveText('Saved! first second');
        $this->expect($alert->locator('span'))->toHaveCount(2);

        $screenshot = $alert->screenshot();
        self::assertNotNull($screenshot);
        $png = base64_decode($screenshot, true);
        self::assertIsString($png);
        self::assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);
    }

    public function testEmptyNoticeReplacesThePreviousMount(): void
    {
        $first = $this->mount('<twig:Notice text="Saved!" />');
        $this->expect($first->getByRole('alert'))->toBeVisible();

        $empty = $this->mount('<twig:Notice :text="message" />', ['message' => '  ']);
        $this->expect($empty)->toHaveText('No message');
        $this->expect($empty->page()->getByRole('alert'))->toHaveCount(0);
        $this->expect($empty->locator('span'))->toHaveCount(0);
    }

    public function testEmbeddedContentIsScopedToThePanel(): void
    {
        $root = $this->mount(<<<'TWIG'
            <twig:Panel>
                <twig:Badge label="Inside" />
            </twig:Panel>
            <twig:Badge label="Outside" />
            TWIG);

        $this->expect($root->locator('section span'))->toHaveText('Inside');
        $this->expect($root->locator(':scope > span'))->toHaveText('Outside');
    }
}
