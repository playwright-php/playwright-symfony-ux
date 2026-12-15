<?php

declare(strict_types=1);

/*
 * Installs the importmap packages of the fixture application, which the browser loads,
 * before the suite runs.
 */

require dirname(__DIR__).'/vendor/autoload.php';

$console = escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/Fixtures/App/console');
exec($console.' importmap:install --no-interaction 2>&1', $output, $status);
if (0 !== $status) {
    fwrite(STDERR, implode("\n", $output)."\n");
    exit($status);
}
