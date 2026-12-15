# Live Component

A Live Component is a Twig component driven by the Stimulus controller
`live`. Mount it like any Twig component, wait for its controller, then use
native Playwright locators and assertions: Live renders everything it knows
into the DOM.

```php
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\Stimulus\TestsStimulusControllers;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

final class CounterTest extends PlaywrightTestCase
{
    use TestsStimulusControllers;
    use TestsTwigComponents;

    public function testIncrement(): void
    {
        $root = $this->mount('<twig:Counter />');
        $counter = $root->locator('[data-controller~="live"]');
        $this->assertStimulusControllerConnected($counter, 'live');

        $counter->getByRole('button', ['name' => 'Add one'])->click();

        $this->expect($counter)->toContainText('Count: 1');
    }
}
```

The page must start Stimulus with the `live` controller and expose the
application as `window.Stimulus`, see [Stimulus](stimulus.md). Register the
Live Component routes in the test environment.

## What the DOM holds

- **Rendered output**: assert it with `toHaveText()`, `toContainText()` or
  `toBeVisible()`. The assertions retry until Live renders again.
- **A model field**: its input holds the value typed so far, before any
  request: `$this->expect($input)->toHaveValue('Ada')`.
- **Props**: Live stores them as JSON in the `data-live-props-value`
  attribute of the component, refreshed on each render. Read it with
  `getAttribute()` and `json_decode()` once the render you wait for is visible.
- **Loading**: Live sets `aria-busy="true"` on the component during a
  request and removes it afterwards:
  `$this->expect($counter)->not()->toHaveAttribute('aria-busy', 'true')`.
