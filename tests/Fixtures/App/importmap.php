<?php

declare(strict_types=1);

/**
 * Returns the importmap for this application.
 *
 * - "path" is a path inside the asset mapper system. Use the
 *     "debug:asset-map" command to see the full list of paths.
 *
 * - "entrypoint" (JavaScript only) set to true for any module that will
 *     be used as an "entrypoint" (and passed to the importmap() Twig function).
 *
 * The "importmap:require" command can be used to add new entries to this file.
 *
 * @return array<string, array{
 *     path: string,
 *     type?: 'js'|'css'|'json',
 *     entrypoint?: bool,
 * }|array{
 *     version: string,
 *     package_specifier?: string,
 *     type?: 'js'|'css'|'json',
 *     entrypoint?: bool,
 * }>
 */
return [
    'shortcut' => ['path' => './shortcut.js', 'entrypoint' => true],
    'shop' => ['path' => './shop.js', 'entrypoint' => true],
    'app' => ['path' => './app.js', 'entrypoint' => true],
    '@symfony/stimulus-bundle' => ['path' => '@symfony/stimulus-bundle/loader.js'],
    '@hotwired/stimulus' => ['version' => '3.2.2'],
    '@symfony/ux-live-component' => ['path' => '@symfony/ux-live-component/live_controller.js'],
    '@hotwired/turbo' => ['version' => '8.0.23'],
];
