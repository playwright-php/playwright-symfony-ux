<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Internal;

/** @internal */
final class BridgeAssets
{
    public static function script(): string
    {
        return "(() => {\n".self::read(['bootstrap'])."\n})();";
    }

    /** @param list<string> $names */
    private static function read(array $names): string
    {
        return implode("\n", array_map(static function (string $name): string {
            $source = file_get_contents(dirname(__DIR__, 2).'/assets/'.$name.'.js');
            if (false === $source) {
                throw new \RuntimeException('Missing UX browser asset: '.$name);
            }

            return $source;
        }, $names));
    }
}
