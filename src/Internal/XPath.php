<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Internal;

/** @internal */
final class XPath
{
    public static function literal(string $value): string
    {
        if (!str_contains($value, "'")) {
            return "'".$value."'";
        }
        if (!str_contains($value, '"')) {
            return '"'.$value.'"';
        }

        return 'concat('.implode(', "\'", ', array_map(static fn (string $part): string => "'".$part."'", explode("'", $value))).')';
    }
}
