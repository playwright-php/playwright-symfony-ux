<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\TwigComponent;

final readonly class ComponentRender
{
    /**
     * @internal
     *
     * @param array<string,mixed> $inputs
     * @param array<string,mixed> $props
     * @param array<string,mixed> $variables
     * @param array<string,mixed> $attributes
     */
    public function __construct(
        public string $name,
        public string $template,
        public array $inputs,
        public array $props,
        public array $variables,
        public array $attributes,
        public ComponentTree $children,
    ) {
    }
}
