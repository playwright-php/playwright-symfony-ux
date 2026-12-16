![Playwright PHP for Symfony UX](.github/playwright-symfony-ux.webp)

**EXPERIMENTAL** This component is currently experimental and is likely to change, or even change drastically.

A stable release is planned for spring 2027. Until then, feedback and support are appreciated.

Mount Twig components in a real browser with your application’s CSS and JavaScript.

## Getting started

These examples require unreleased changes in Playwright PHP and
Playwright Symfony. See [installation and requirements](docs/installation.md)
for setup instructions. The [fixture application](tests/Fixtures/App)
provides the routes, components and assets used here.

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
