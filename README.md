![Playwright PHP for Symfony UX](.github/playwright-symfony-ux.webp)

**EXPERIMENTAL** This component is currently experimental and is likely to change, or even change drastically.

A stable release is planned for spring 2027. Until then, feedback and support are appreciated.

Mount a Twig component in a real browser and check its HTML, props, template and nested components.

## Getting started

These examples require unreleased changes in Playwright PHP and
Playwright Symfony. See [installation and requirements](docs/installation.md)
for setup instructions. The [fixture application](tests/Fixtures/App)
provides the routes, components and assets used here.

## Test a component in isolation

Mount a Twig component on its own page. This example starts with an input
containing whitespace. The component trims it, exposes an uppercase heading
and renders two badges.

```php
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Ux\TwigComponent\TestsTwigComponents;

final class NoticeTest extends PlaywrightTestCase
{
    use TestsTwigComponents;

    public function testNotice(): void
    {
        $notice = $this->mountTwigComponent('Notice', ['text' => ' Saved! '],
            layout: '@PlaywrightSymfonyUx/empty.html.twig',
        );

        $this->expect($notice)->toContainText('Saved!');
        $this->expect($notice)->toHaveInputProp('text', ' Saved! ');
        $this->expect($notice)->toHaveProp('text', 'Saved!');
        $this->expect($notice)->toHaveVariable('heading', 'SAVED!');
        $this->expect($notice)->toRenderComponent('Badge', count: 2);
    }
}
```

The empty layout loads no application assets. Omit `layout` to start the
application or pass a Twig layout with a specific entrypoint.

## Guides

- [Pages, mounts, Twig components and assets](docs/components.md)

## Development

From this checkout, run `make setup` and `make ci`. Use `make test` for the
in-process suite and
`make inspect-layouts` to list the assets requested by each layout.
The suite deliberately exercises application errors and missing assets.

## Contributing

Playwright PHP is a community project. Contributions are welcome!<br>
[Report a bug](https://github.com/playwright-php/playwright-symfony-ux/issues/new), [suggest a feature](https://github.com/playwright-php/playwright-symfony-ux/issues/new) or [submit a pull request](https://github.com/playwright-php/playwright-symfony-ux/pulls).<br>
If Playwright PHP helps you in your daily work, consider [supporting its development](https://github.com/sponsors/smnandre).

## License

This package is released by the [Playwright PHP](https://playwright-php.dev) project under the MIT License.<br>
See the [LICENSE](LICENSE) and [NOTICE](NOTICE) files for more information.
