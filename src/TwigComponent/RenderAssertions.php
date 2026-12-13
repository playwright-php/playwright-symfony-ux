<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\TwigComponent;

/** @internal */
trait RenderAssertions
{
    public function toUseTemplate(string $template): void
    {
        $this->verify(__FUNCTION__, $this->consumeNegation(), ['template' => $template], $template,
            fn () => ['available' => true, 'value' => $this->scope->render()->template]);
    }

    public function toHaveInputProp(string $name, mixed $expected): void
    {
        $this->checkRender(__FUNCTION__, 'inputs', $name, $expected);
    }

    public function toHaveProp(string $name, mixed $expected): void
    {
        $this->checkRender(__FUNCTION__, 'props', $name, $expected);
    }

    public function toHaveVariable(string $name, mixed $expected): void
    {
        $this->checkRender(__FUNCTION__, 'variables', $name, $expected);
    }

    public function toRenderComponent(string $name, ?int $count = null): void
    {
        $negated = $this->consumeNegation();
        if (null !== $count && $count < 0) {
            throw new \InvalidArgumentException('Render count must not be negative.');
        }
        $this->verify(__FUNCTION__, $negated, ['component' => $name, 'count' => $count], $count ?? true, function () use ($name, $count) {
            $matches = $this->scope->render()->children->all($name);

            return ['available' => true, 'value' => null === $count ? [] !== $matches : count($matches)];
        });
    }

    /** @param 'inputs'|'props'|'variables' $field */
    private function checkRender(string $matcher, string $field, string $name, mixed $expected): void
    {
        $this->verify($matcher, $this->consumeNegation(), [$field => $name], $expected, function () use ($field, $name) {
            $values = $this->scope->render()->{$field};

            return ['available' => array_key_exists($name, $values), 'value' => $values[$name] ?? null];
        });
    }
}
