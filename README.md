![Playwright PHP for Symfony UX](.github/playwright-symfony-ux.webp)

**EXPERIMENTAL** This component is currently experimental and is likely to change, or even change drastically.

A stable release is planned for spring 2027. Until then, feedback and support are appreciated.

Test Symfony UX in a real browser. Mount a Twig component with your application's
assets, check when a Stimulus controller connects, compare a Live Component's
model with its rendered props or follow a Turbo Frame navigation.

## Getting started

Use PHP 8.4 or later and Symfony 7.4 or 8.x.

```sh
composer require --dev playwright-php/playwright-symfony-ux:^0.1
vendor/bin/playwright-install chromium
```

Follow the [installation guide](docs/installation.md) to register both bundles
in `test`. The [fixture application](tests/Fixtures/App) provides the components,
routes and assets used below.

## Test a component in isolation

Use Playwright locators to inspect the rendered component and capture it
without the surrounding page.

```php
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

final class NoticeTest extends PlaywrightTestCase
{
    use TestsTwigComponents;

    public function testNotice(): void
    {
        $root = $this->mount('<twig:Notice text="Saved!" />');
        $notice = $root->getByRole('alert');

        $this->expect($notice)->toBeVisible();
        $this->expect($notice)->toContainText('Saved!');
        $notice->screenshot(__DIR__.'/notice.png');
    }
}
```

By default, the mount loads your application's `app` entrypoint. Pass
`layout: '@PlaywrightSymfonyUx/empty.html.twig'` for a bare page or
choose a [custom layout](docs/twig-component.md#choose-a-layout).

## Check what changed before the next request

The [Counter input](tests/Fixtures/App/templates/components/Counter.html.twig)
uses `norender|name`. Type a name and check the value Live holds in JavaScript.
The rendered prop still contains the previous value until the next action.

```php
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\LiveComponent\TestsLiveComponents;

final class CounterTest extends PlaywrightTestCase
{
    use TestsLiveComponents;

    public function testDeferredName(): void
    {
        $counter = $this->mountLiveComponent('Counter');
        $this->expect($counter)->toBeConnected();

        $counter->getByRole('textbox')->fill('Ada');
        $this->expect($counter)->toHaveModelValue('name', 'Ada');
        $this->expect($counter)->toHaveProp('name', '');

        $counter->getByRole('button', ['name' => 'Add one'])->click();
        $this->expect($counter)->toHaveProp('name', 'Ada');
    }
}
```

Isolated mounts need the test kernel. To test an existing page, pass the
page or a locator from it to the relevant [Live Component](docs/live-component.md)
or [Turbo](docs/turbo.md) helper. For Stimulus, pass a locator. Controller
and Live model checks need the running application exposed as `window.Stimulus`.

## Guides

- [Twig Component](docs/twig-component.md)
- [Stimulus](docs/stimulus.md)
- [Live Component](docs/live-component.md)
- [Turbo](docs/turbo.md)

## Development

From this checkout, run `make setup` and `make ci`. Use `make test` for the
in-process suite and
`make inspect-layouts` to list the assets requested by each layout.

## Contributing

Playwright PHP is a community project. Contributions are welcome!<br>
[Report a bug](https://github.com/playwright-php/playwright-symfony-ux/issues/new), [suggest a feature](https://github.com/playwright-php/playwright-symfony-ux/issues/new) or [submit a pull request](https://github.com/playwright-php/playwright-symfony-ux/pulls).<br>
If Playwright PHP helps you in your daily work, consider [supporting its development](https://github.com/sponsors/smnandre).

## License

This package is released by the [Playwright PHP](https://playwright-php.dev) project under the MIT License.<br>
See the [LICENSE](LICENSE) and [NOTICE](NOTICE) files for more information.
