<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\TwigComponent;

final class ComponentTree
{
    /** @var list<ComponentRender> */
    private array $nodes = [];

    /** @internal */
    public function append(ComponentRender $render): void
    {
        $this->nodes[] = $render;
    }

    /** @return list<ComponentRender> */
    public function all(?string $name = null): array
    {
        $matches = [];
        foreach ($this->nodes as $node) {
            if (null === $name || $name === $node->name) {
                $matches[] = $node;
            }
            array_push($matches, ...$node->children->all($name));
        }

        return $matches;
    }

    public function one(string $name): ComponentRender
    {
        $matches = $this->all($name);
        if (1 !== count($matches)) {
            throw new \LogicException(sprintf('Expected exactly one render of "%s", found %d.%s%s', $name, count($matches), PHP_EOL, $this->dump()));
        }

        return $matches[0];
    }

    public function dump(): string
    {
        return $this->format('');
    }

    private function format(string $indent): string
    {
        $lines = '';
        foreach ($this->nodes as $index => $node) {
            $last = $index === array_key_last($this->nodes);
            $lines .= $indent.($last ? '└── ' : '├── ').$node->name.' ('.$node->template.')'.PHP_EOL;
            $lines .= $node->children->format($indent.($last ? '    ' : '│   '));
        }

        return $lines;
    }
}
