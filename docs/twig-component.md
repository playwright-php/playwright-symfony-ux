# Twig Component

## Getting started

`mount()` renders a Twig fragment in a new browser document. It returns a
Playwright locator for the wrapper around the fragment, which can contain
several elements. Each mount uses a single-use test route and needs the
[in-process kernel and route setup](installation.md).

```php
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

final class MessagesTest extends PlaywrightTestCase
{
    use TestsTwigComponents;

    public function testMessages(): void
    {
        $root = $this->mount(
            '<twig:Notice :text="message" /><twig:Badge label="Third" />',
            ['message' => 'Saved!'],
        );
        $notice = $root->getByRole('alert');
        $this->expect($notice)->toContainText('Saved!');
        $this->expect($notice)->toHaveScreenshot('notice.png');
    }
}
```

### Choose a layout

| Layout under `@PlaywrightSymfonyUx/` | What it loads |
|---|---|
| `app.html.twig` (default) | `importmap('app')` including the application's eager imports and CSS |
| `empty.html.twig` | The HTML shell only. Works without AssetMapper. |

Pass an application template to control the rest. The layout must output
`{{ mount() }}` exactly once. See [the shop layout](../tests/Fixtures/App/templates/shop.html.twig).

Run `make inspect-layouts` to see external JS and CSS paths per test. An
import map lists available modules. Only requested URLs appear in the
resource report. Inline scripts have no URL. Check controller readiness and
computed styles separately, as in [MountLayoutTest](../tests/Browser/MountLayoutTest.php).

## Locators

`$root` is a standard Playwright locator. In the example, `$root->getByRole('alert')`
selects the notice and leaves out its sibling badge. Use the same locators
for actions such as clicking a button inside a component.

## Assertions

Use native Playwright assertions on the rendered elements. The example
checks the text and compares the alert with a screenshot baseline.

The screenshot comparison covers the alert and its children. The sibling
badge is outside the capture. Use `$root` to include the whole fragment.
By default, the first run writes a missing baseline and fails. Inspect the
image and run the test again to compare it with the baseline.
To save an image without comparing it, call `$notice->screenshot(__DIR__.'/notice.png')`.
