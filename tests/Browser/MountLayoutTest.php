<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Browser;

use PHPUnit\Framework\Attributes\Group;
use Playwright\Page\PageInterface;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

#[Group('browser')]
final class MountLayoutTest extends PlaywrightTestCase
{
    use TestsTwigComponents;

    public function testDefaultStartsApplicationAndAppliesItsCss(): void
    {
        $root = $this->mount('<span>Default</span>');
        $this->expect($root)->toHaveCSS('display', 'grid');
        self::assertSame('true', $root->page()->evaluate('() => document.documentElement.dataset.appReady'));
        self::assertTrue($this->requested($root->page(), 'app'));
    }

    public function testHtmlOnlyAfterApplicationMount(): void
    {
        $this->mount('First');
        $badge = $this->mountTwigComponent('Badge', ['label' => '<em>plain</em>'], layout: '@PlaywrightSymfonyUx/empty.html.twig');
        $this->expect($badge)->toHaveText('<em>plain</em>');
        $this->expect($badge)->toHaveProp('label', '<em>plain</em>');
        self::assertSame(0, $badge->page()->locator('script, link[rel="stylesheet"], em')->count());
        self::assertFalse($badge->page()->evaluate('() => !!window.Stimulus || !!customElements.get("turbo-frame")'));
    }

    public function testCustomShellAndEntrypoint(): void
    {
        $badge = $this->mountTwigComponent('Badge', ['label' => 'Shop'], layout: 'shop.html.twig');
        $this->expect($badge->page())->toHaveTitle('Shop layout');
        $this->expect($badge)->toHaveCSS('padding-left', '17px');
        $this->expect($badge->page()->locator('#shop span'))->toHaveText('Shop');
        self::assertSame('true', $badge->page()->evaluate('() => document.documentElement.dataset.shopReady'));
        self::assertTrue($this->requested($badge->page(), 'shop'));
        $this->assertNoApp($badge->page());
    }

    public function testMissingEntrypointDoesNotLoadTheApplication(): void
    {
        $this->overrideTemplate('missing.html.twig', "{{ importmap('missing-entrypoint') }}{{ mount() }}");
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('missing-entrypoint');
        $this->mount('Hello', layout: 'missing.html.twig');
    }

    public function testDuplicatePlaceholder(): void
    {
        $this->overrideTemplate('broken.html.twig', '{{ mount() }}{{ mount() }}');
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('exactly once');
        $this->mount('Hello', layout: 'broken.html.twig');
    }

    public function testMissingPlaceholder(): void
    {
        $this->overrideTemplate('broken.html.twig', '<p>No content</p>');
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('exactly once');
        $this->mount('Hello', layout: 'broken.html.twig');
    }

    #[\PHPUnit\Framework\Attributes\After(2)]
    protected function reportAssets(): void
    {
        if ('1' !== getenv('REPORT_MOUNT_ASSETS')) {
            return;
        }
        $assets = $this->getPage()->evaluate(<<<'JS'
            () => {
                const urls = performance.getEntriesByType('resource')
                    .map(entry => new URL(entry.name).pathname)
                    .filter(path => /\.(css|js)$/.test(path));
                return [...new Set(urls)].sort().join('\n');
            }
            JS);
        if (is_string($assets)) {
            fwrite(STDERR, "\n".$this->name()."\n".($assets ?: '(no external JS or CSS)')."\n");
        }
    }

    private function assertNoApp(PageInterface $page): void
    {
        self::assertFalse($this->requested($page, 'app'));
        self::assertFalse($page->evaluate('() => document.documentElement.hasAttribute("data-app-ready")'));
        self::assertFalse($page->evaluate('() => Array.from(document.styleSheets).some(sheet => sheet.href?.includes("/styles-"))'));
    }

    private function requested(PageInterface $page, string $module): bool
    {
        return true === $page->evaluate(<<<'JS'
            name => {
                const imports = JSON.parse(document.querySelector('script[type="importmap"]').textContent).imports;
                if (!imports[name]) throw new Error('Missing import map entry: ' + name);
                const url = new URL(imports[name], document.baseURI).href;
                return performance.getEntriesByName(url, 'resource').length > 0;
            }
            JS, $module);
    }
}
