# Installation

Use PHP 8.4 or later with Symfony 7.4 or 8.x. For the browser tests, install
Composer, Node.js 20 or later and Chromium. The [Composer manifest](../composer.json)
lists the required Playwright packages. Until compatible versions are available,
use development builds of both packages.

## Run the fixture application

The bundle uses the Playwright Symfony request journal to report mount failures.

From the bundle root, run `make setup` to install dependencies, browsers
and import map assets. Run `make ci` to check the build.

## Use your own Symfony application

For a local trial, make all three projects available to the application's
root Composer manifest. Composer ignores repositories declared by dependencies.
Use local copies or archives of the same revisions. Keep the Playwright
packages and PHPUnit in development dependencies.

Register both bundles in the `test` environment: Playwright Symfony registers
its request journal only there. Add these entries to the array returned by
`config/bundles.php`.

```php
Playwright\Symfony\PlaywrightSymfonyBundle::class => ['test' => true],
Playwright\Symfony\Ux\PlaywrightSymfonyUxBundle::class => ['test' => true],
```

Enable the Symfony test container: the bundle refuses to build without
`framework.test` or without the Playwright Symfony request journal. Match the
host in `PLAYWRIGHT_BASE_URL` to an intercepted host. For example, use `http://localhost` with the following
configuration.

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
Run `vendor/bin/playwright-install chromium` and, with AssetMapper,
`php bin/console importmap:install`.
