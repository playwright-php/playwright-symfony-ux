# Installation

Use PHP 8.4 or later with Symfony 7.4 or 8.x. For the browser tests, install
Composer, Node.js 20 or later and Chromium. Composer installs Playwright PHP
1.7 or later in the 1.x series and Playwright Symfony 0.13.x with the bundle.

The fixture uses Symfony UX 3.9 and Turbo 8. In your application, install
only the packages used by the features you test.

| What you test | What the test needs |
| --- | --- |
| A Twig fragment in isolation | The test kernel and mount route below. Add `symfony/ux-twig-component` for component tags. |
| A Stimulus controller | The running [Stimulus application](stimulus.md) exposed as `window.Stimulus` for runtime assertions. |
| A Live Component | `symfony/ux-live-component`, the Live routes and the `live` controller. Connection and model checks use `window.Stimulus`. |
| A Turbo Frame | Turbo 8 loaded in the page. The frame helper works independently of Live Component. |

## Use your own Symfony application

Install the bundle alongside PHPUnit in your development dependencies.

```sh
composer require --dev playwright-php/playwright-symfony-ux:^0.1
vendor/bin/playwright-install chromium
```

Register both bundles in the `test` environment. Playwright Symfony registers
its request journal only there. Keep your existing entries in
`config/bundles.php` and add the two bundles below.

```php
return [
    // Existing bundles…
    Playwright\Symfony\PlaywrightSymfonyBundle::class => ['test' => true],
    Playwright\Symfony\Ux\PlaywrightSymfonyUxBundle::class => ['test' => true],
];
```

Enable the Symfony test container with `framework.test`. The bundle uses
the Playwright Symfony request journal to report mount failures. Match the
host in `PLAYWRIGHT_BASE_URL` to an intercepted host. For example, use
`http://localhost` with the following configuration.

```yaml
# config/packages/playwright.yaml
when@test:
    framework:
        test: true
    playwright:
        intercepted_hosts: [localhost]
```

For isolated mounts, add `config/routes/test/playwright_ux.yaml`. Visiting
a normal application route needs no mount route.

```yaml
playwright_ux:
    resource: '@PlaywrightSymfonyUxBundle/config/routes.php'
```

The bundle uses Twig. The default [mount layout](twig-component.md) loads the
`app` entrypoint with AssetMapper (`symfony/asset-mapper`). With another asset
pipeline, pass your own layout. Install only the Symfony UX packages
you need, using version 3.9 or later in the 3.x series. Mounting a Twig
component requires `symfony/ux-twig-component`. Inline Twig mounts work without it.
With AssetMapper, run `php bin/console importmap:install`.

## Run the fixture application

From the bundle root, run `make setup` to install dependencies, Chromium
and import map assets. Run `make ci` to check the build.
