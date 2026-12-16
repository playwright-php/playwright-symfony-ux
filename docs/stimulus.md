# Stimulus

## Getting started

An element can have a `data-controller` attribute before Stimulus connects it.
Expose the running application as `window.Stimulus` in the entrypoint loaded by
the page or [mount layout](twig-component.md#choose-a-layout).

```js
import { startStimulusApp } from '@symfony/stimulus-bundle';

window.Stimulus = startStimulusApp();
```

This example uses the [delivery-summary controller](../tests/Fixtures/App/assets/controllers/delivery_summary_controller.js).
The button dispatches a delivery choice. The controller updates the summary
and increments its numeric `updates` value.

```php
<?php

use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\Stimulus\TestsStimulusControllers;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

final class DeliverySummaryTest extends PlaywrightTestCase
{
    use TestsStimulusControllers;
    use TestsTwigComponents;

    public function testExpressDelivery(): void
    {
        $root = $this->mount(<<<'TWIG'
            <div data-controller="delivery-summary" data-action="delivery:change->delivery-summary#refresh">
                <span data-delivery-summary-target="method"></span>
                <span data-delivery-summary-target="price"></span>
                <button onclick="this.dispatchEvent(new CustomEvent('delivery:change', {
                    bubbles: true, detail: { method: 'express', price: 12 }
                }))">Express</button>
            </div>
            TWIG);
        $summary = $this->getStimulusController($root, 'delivery-summary');
        $this->expect($summary)->toBeConnected();

        $summary->getByRole('button')->click();

        $this->expect($summary)->toContainText('Express delivery');
        $this->expect($summary)->toContainText('12 EUR');
        $this->expect($summary)->toHaveControllerValue('updates', 1);
    }
}
```

## Locators

`mount()` returns the fragment's root locator. Pass it or a locator from a
visited page to `getStimulusController()`. If several elements use the same
identifier, supply the HTML ID as a named argument, for example `id: 'cart'`.
The result is a locator for the controller element. Use native Playwright
gestures such as `click()`, `fill()` and `press()` on it or its descendants.

The locator matches the root itself or a descendant with that identifier
in `data-controller`. It can locate the element before Stimulus starts.

Call `getStimulusController()` on a controller locator to search only its
descendants. This excludes the parent even when it has the same identifier.

```php
$root = $this->mount(<<<'TWIG'
    <div data-controller="delivery-summary">
        <p data-controller="greeting"></p>
        <p id="recipient" data-controller="greeting" data-greeting-name-value="Ada"></p>
    </div>
    TWIG);
$summary = $this->getStimulusController($root, 'delivery-summary');
$recipient = $summary->getStimulusController('greeting', id: 'recipient');

$this->expect($recipient)->toBeConnected();
$this->expect($recipient)->toHaveText('Hello, Ada!');
```

## Assertions

| Assertion | What Stimulus reports |
| --- | --- |
| `toBeConnected()` | The application has a controller instance for this element and identifier. |
| `toHaveControllerValue('updates', 1)` | The typed value of `updatesValue`, including its default when the attribute is absent. The number `1` differs from the string `'1'`. |
| `toHaveTargetCount('method', 1)` | The number of elements in `methodTargets`. A nested instance of the same controller owns its own targets. |
| `toHaveOutletCount('shortcut', 1)` | The number of connected controllers in `shortcutOutlets`. |

Playwright retries in the browser and resolves the locator again if the page
replaces the element. The default timeout is 5 seconds. Use `withTimeout(250)`
for 250 milliseconds or `withTimeout(0)` for a single observation.

`not()->toBeConnected()` requires a running application and one matching
element. If the element should disappear, use `toHaveCount(0)`. Value, target
and outlet assertions require a connected controller even with `not()`.
