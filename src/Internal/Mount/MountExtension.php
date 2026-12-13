<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Internal\Mount;

use Twig\Error\RuntimeError;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

/** @internal */
final class MountExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [new TwigFunction('mount', $this->root(...), ['needs_context' => true])];
    }

    /** @param array<string,mixed> $context */
    public function root(array $context): Markup
    {
        $root = $context['__playwright_mount'] ?? null;
        if (!$root instanceof Markup) {
            throw new RuntimeError('mount() is only available in a Playwright fixture layout.');
        }

        return $root;
    }
}
