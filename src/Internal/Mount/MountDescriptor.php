<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Internal\Mount;

/** @internal */
final readonly class MountDescriptor
{
    /** @param array<string, mixed> $context */
    public function __construct(
        public string $source,
        public array $context,
        public string $layout,
    ) {
    }
}
