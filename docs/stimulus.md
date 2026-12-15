# Stimulus

## Getting started

An element carries its `data-controller` attribute before Stimulus connects
the controller, so the DOM alone cannot tell whether the controller runs.
`assertStimulusControllerConnected()` waits until Stimulus has an instance
for the element and the identifier.

Expose the application as `window.Stimulus` in the entrypoint the page loads:

```js
import { startStimulusApp } from '@symfony/stimulus-bundle';

window.Stimulus = startStimulusApp();
```

```php
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\Stimulus\TestsStimulusControllers;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

final class GreetingTest extends PlaywrightTestCase
{
    use TestsStimulusControllers;
    use TestsTwigComponents;

    public function testGreeting(): void
    {
        $root = $this->mount('<p data-controller="greeting" data-greeting-name-value="Ada"></p>');
        $greeting = $root->locator('[data-controller~="greeting"]');

        $this->assertStimulusControllerConnected($greeting, 'greeting');
        $this->expect($greeting)->toHaveText('Hello, Ada!');
    }
}
```

The locator must match one element. The assertion waits 5 seconds by
default: pass a timeout in milliseconds as the third argument.

## Values and targets

Stimulus keeps values and targets in the DOM, so native Playwright
assertions check them:

- A value lives in its `data-*-value` attribute, which Stimulus updates when
  the controller changes the value:
  `$this->expect($greeting)->toHaveAttribute('data-greeting-name-value', 'Ada')`.
- Targets are the elements with a matching `data-*-target` attribute:
  `$this->expect($root->locator('[data-cart-target~="item"]'))->toHaveCount(2)`.
