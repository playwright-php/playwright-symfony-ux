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
        $notice = $this->mountTwigComponent('Notice', ['text' => ' Saved! ']);
        $expect = $this->expect($notice)->withTimeout(0);
        $expect->toBeVisible();
        $expect->toHaveAttribute('role', 'alert');
        $expect->toUseTemplate('components/Notice.html.twig');
        $expect->toHaveInputProp('text', ' Saved! ');
        $expect->toHaveProp('text', 'Saved!');
        $expect->toHaveVariable('text', 'Saved!');
        $expect->toHaveVariable('heading', 'SAVED!');
        $expect->toRenderComponent('Badge', count: 2);
        $expect->not()->toRenderComponent('Notice');
        $this->assertComponentRendered('Notice');
        $this->assertComponentRendered('Badge', 2);
        $this->assertComponentNotRendered('Reservation');
        $this->assertTemplateRendered('components/Badge.html.twig', 2);
        self::assertSame('second', $this->components()->all('Badge')[1]->inputs['label']);
        self::assertStringContainsString('├── Badge', $this->components()->dump());
    }

    public function testDynamicTemplate(): void
    {
        $this->captureTemplateVariables();
        $scope = $this->mountTwigComponent('Notice', ['text' => '  ']);
        $this->expect($scope)->toUseTemplate('components/EmptyNotice.html.twig');
        $this->expect($scope)->toHaveText('No message');
        $this->assertTemplateVariable('components/EmptyNotice.html.twig', 'text', '');
        $this->assertComponentNotRendered('Badge');
    }

    public function testAnonymous(): void
    {
        $badge = $this->mountTwigComponent('Badge', ['label' => 'New']);
        $this->expect($badge)->toHaveProp('label', 'New');
        $this->expect($badge)->toHaveText('New');
    }

    public function testEmbeddedContentBelongsToTheRenderingParent(): void
    {
        $root = $this->mount(<<<'TWIG'
            <twig:Panel>
                <twig:Badge label="Inside" />
            </twig:Panel>
            <twig:Badge label="Outside" />
            TWIG);
        $this->expect($root->locator('section'))->toHaveText('Inside');
        $this->assertComponentRendered('Badge', 2);
        $panel = $this->components()->one('Panel');
        self::assertSame('components/Panel.html.twig', $panel->template);
        self::assertSame('Inside', $panel->children->one('Badge')->inputs['label']);
    }

    public function testDocumentIsolationAndAmbiguity(): void
    {
        $this->mountTwigComponent('Notice', ['text' => 'Hey']);
        try {
            $this->components()->one('Badge');
            self::fail('Duplicate renders must be ambiguous.');
        } catch (\LogicException $error) {
            self::assertStringContainsString('found 2', $error->getMessage());
        }
        $this->mountTwigComponent('Badge', ['label' => 'Only']);
        $this->assertComponentNotRendered('Notice');
        $this->assertTemplateRendered('components/Notice.html.twig', 0);
        $this->assertComponentRendered('Badge', 1);
    }

    public function testMissingValuesDoNotPassNegativeChecks(): void
    {
        $badge = $this->mountTwigComponent('Badge', ['label' => 'New']);
        $expect = $this->expect($badge)->withTimeout(0);
        try {
            $expect->not()->toHaveProp('missing', 'value');
            self::fail('Missing prop passed.');
        } catch (\PHPUnit\Framework\AssertionFailedError $error) {
            self::assertStringContainsString('missing', $error->getMessage());
        }
        $expect->toHaveProp('label', 'New');
    }

    public function testUnknownRequestCannotProveAbsence(): void
    {
        $this->mountTwigComponent('Badge', ['label' => 'New']);
        $this->expectException(\InvalidArgumentException::class);
        $this->assertTemplateRendered('components/Badge.html.twig', 0, 'unknown');
    }

    public function testFragments(): void
    {
        $this->overrideTemplate('components/Badge.html.twig', '<i>One</i><i>Two</i>');
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('one root');
        $this->mountTwigComponent('Badge', ['label' => 'New']);
    }
}
