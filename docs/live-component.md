# Live Component

## Getting started

Install `symfony/ux-live-component` in the application and register the Live
Component routes in the test environment. The page needs the `live` controller.
Expose the running [Stimulus application](stimulus.md) as `window.Stimulus`
for connection and model assertions.

This [Counter](../tests/Fixtures/App/Component/Counter.php) starts at one.
Clicking the [button](../tests/Fixtures/App/templates/components/Counter.html.twig)
calls a Live action that increments the count and renders the component again.

```php
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\LiveComponent\TestsLiveComponents;

final class CounterTest extends PlaywrightTestCase
{
    use TestsLiveComponents;

    public function testIncrement(): void
    {
        $counter = $this->mountLiveComponent('Counter', ['count' => 1]);
        $this->expect($counter)->toBeConnected();

        $counter->getByRole('button', ['name' => 'Add one'])->click();

        $this->expect($counter)->toHaveProp('count', 2);
        $this->expect($counter)->toContainText('Count: 2');
    }
}
```

## Locators

`mountLiveComponent()` mounts a single component through the in-process
[Twig mount](twig-component.md). It accepts the component name, initial
props and an optional `layout` that selects the assets for this page.

Use `getLiveComponent()` on a page or a locator to find an existing instance.
It matches the root itself or a descendant by its Live component name.
Narrow the root when the page contains several instances of the same component.

```php
$page = $this->visit('/dashboard');
$counter = $this->getLiveComponent($page->locator('main'), 'Counter');
$this->expect($counter)->toBeVisible();
```

Both helpers return a Playwright locator. Keep using native actions such
as `click()` and `fill()` on its descendants. Finding an existing component
and checking it in the browser also work with a separate HTTP server.

## Assertions

| Assertion | What it checks |
| --- | --- |
| `toBeConnected()` | Stimulus has connected the `live` controller to this element. |
| `toHaveProp('count', 2)` | A top-level property in the JSON rendered into `data-live-props-value`. Types matter. |
| `toHaveModelValue('name', 'Ada')` | The current value of the model in Live's JavaScript component. |
| `toBeLoading()` | The root currently has `aria-busy="true"`. |

The Counter's input uses `data-model="norender|name"`. Typing updates the
model immediately. The rendered prop changes on the next request.

```php
$counter = $this->mountLiveComponent('Counter');
$this->expect($counter)->toBeConnected();

$counter->getByRole('textbox')->fill('Ada');

$this->expect($counter)->toHaveModelValue('name', 'Ada');
$this->expect($counter)->toHaveProp('name', '');

$counter->getByRole('button')->click();
$this->expect($counter)->toHaveProp('name', 'Ada');
```

Playwright retries these checks in the browser for up to five seconds.
Use `withTimeout(0)` for a single observation. A missing component cannot
satisfy a negated assertion.

A fast response can finish before `click()` returns. To wait for a specific
render, check the resulting prop or visible text. `not()->toBeLoading()`
can also pass before a request starts.
