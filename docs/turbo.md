# Turbo

## Getting started

Load Turbo 8 in the page entrypoint, for example with `import '@hotwired/turbo'`.
The default [mount layout](twig-component.md#choose-a-layout) loads `app`.
In this example, the [frame route](../tests/Fixtures/App/Controller/TurboController.php)
returns a matching `<turbo-frame id="message">` containing `Loaded`.

```php
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\Turbo\TestsTurbo;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

final class MessageFrameTest extends PlaywrightTestCase
{
    use TestsTurbo;
    use TestsTwigComponents;

    public function testLoad(): void
    {
        $root = $this->mount('<turbo-frame id="message"><a href="/turbo/frame">Load</a></turbo-frame>');
        $frame = $this->getTurboFrame($root, 'message');

        $frame->getByRole('link', ['name' => 'Load'])->click();

        $this->expect($frame)->toBeComplete();
        $this->expect($frame)->toHaveSrc('/turbo/frame');
        $this->expect($frame)->toHaveText('Loaded');
    }
}
```

## Locators

`getTurboFrame($root, 'message')` finds a `<turbo-frame>` by its HTML ID. Pass
a page or a locator. The locator itself and its descendants are searched.
The result supports native Playwright actions and locators, including clicks
and role queries inside the frame.

On an existing page, use `TestsTurbo` on its own. Only `mount()` requires
`TestsTwigComponents` and the in-process kernel.

## Assertions

| Assertion | What it checks |
| --- | --- |
| `toBeLoading()` | Turbo has marked the frame `busy` during a request. |
| `toBeComplete()` | The frame has the `complete` attribute and is no longer `busy`. |
| `toHaveSrc('/turbo/frame')` | Both URLs resolve to the same full URL using the document base, including the origin, query and fragment. |

Playwright retries these checks in the browser. A negated check still needs
one matching frame. `toHaveSrc()` also requires a nonempty `src` even with
`not()`.

A fast request can finish before the test sees `busy`. Turbo can also clear
`busy` before rendering finishes. Check the expected content after a click,
especially when the frame already had `complete` from an earlier navigation.

### Streams

Check the target of a stream action. The `<turbo-stream>` element itself
disappears after processing. Here a form submission appends a message.

```php
$root = $this->mount('<form action="/turbo/stream" method="post"><button>Send</button></form><div id="messages"></div>');

$root->getByRole('button', ['name' => 'Send'])->click();

$this->expect($root->locator('#messages'))->toHaveText('Sent');
```

To test how the page handles a pushed message independently of its transport,
pass the stream markup to Turbo directly.

```php
$root = $this->mount('<div id="messages"></div>');

$root->page()->evaluate(
    'html => Turbo.renderStreamMessage(html)',
    '<turbo-stream action="append" target="messages"><template><p>Pushed</p></template></turbo-stream>',
);

$this->expect($root->locator('#messages'))->toHaveText('Pushed');
```
