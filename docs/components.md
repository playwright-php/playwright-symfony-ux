# Pages, components and assets

Use `mount()` for a Twig fragment or `mountTwigComponent()` for one component
with one root element.
Each mount opens a new document through a single-use test route. It needs
the in-process kernel and [route setup](installation.md).

## Inspect a Twig render

```php
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

final class MessagesTest extends PlaywrightTestCase
{
    use TestsTwigComponents;

    public function testMessages(): void
    {
        $root = $this->mount('<twig:Notice text="Saved" /><twig:Badge label="Third" />');
        $this->expect($root->getByRole('alert'))->toContainText('Saved');

        $tree = $this->components();
        $notice = $tree->one('Notice');
        self::assertSame('components/Notice.html.twig', $notice->template);
        self::assertCount(2, $notice->children->all('Badge'));
        self::assertCount(3, $tree->all('Badge'), $tree->dump());
    }
}
```

`all()` walks the subtree in render order. `one()` rejects zero or multiple
matches. The render includes `inputs` before mounting, public `props`,
template `variables`, root `attributes` and `children`. Read individual
scalar values for historical comparisons. Objects can change after rendering.
Missing values fail even when negated. Use `mount()` and the tree for a
fragment with several root elements. No marker is added to component HTML.

## Choose a layout

| Layout under `@PlaywrightSymfonyUx/` | What it loads |
|---|---|
| `app.html.twig` (default) | `importmap('app')` including the application's eager imports and CSS |
| `empty.html.twig` | The HTML shell only |

Pass an application template to control the rest. The layout must output
`{{ mount() }}` exactly once. See [the shop layout](../tests/Fixtures/App/templates/shop.html.twig).

Run `make inspect-layouts` to see external JS and CSS paths per test. An
import map lists available modules. Only requested URLs appear in the
resource report. Inline scripts have no URL. Check controller readiness and
computed styles separately, as in [MountLayoutTest](../tests/Browser/MountLayoutTest.php).
