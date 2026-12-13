<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\TwigComponent;

use Playwright\Symfony\Diagnostics\RequestJournal;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\UX\TwigComponent\Event\PostRenderEvent;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;

/** @internal */
final class ComponentJournal
{
    /** @var array<string, ComponentTree> */
    private array $trees = [];

    /** @var array<string,list<ComponentTree>> */
    private array $stack = [];

    public function __construct(private readonly RequestStack $requests, private readonly RequestJournal $journal)
    {
    }

    public function tree(?string $id = null): ComponentTree
    {
        return $this->trees[$this->journal->renderRequestId($id)] ?? new ComponentTree();
    }

    public function start(PreRenderEvent $event): void
    {
        $request = $this->requests->getMainRequest();
        if (null === $request || null === $id = RequestJournal::requestId($request)) {
            return;
        }
        $this->trees[$id] ??= new ComponentTree();
        $this->stack[$id] ??= [];
        $last = array_key_last($this->stack[$id]);
        $parent = null === $last ? $this->trees[$id] : $this->stack[$id][$last];
        $mounted = $event->getMountedComponent();
        $inputs = array_filter($mounted->getInputProps(), 'is_string', ARRAY_FILTER_USE_KEY);
        $variables = array_filter($event->getVariables(), 'is_string', ARRAY_FILTER_USE_KEY);
        $attributes = $variables[$event->getMetadata()->getAttributesVar()] ?? null;
        $props = $event->getMetadata()->isAnonymous() ? $inputs : array_filter(get_object_vars($event->getComponent()), 'is_string', ARRAY_FILTER_USE_KEY);
        $children = new ComponentTree();
        $parent->append(new ComponentRender(
            $mounted->getName(),
            $event->getTemplate(),
            $inputs,
            $props,
            $variables,
            $attributes instanceof \Symfony\UX\TwigComponent\ComponentAttributes ? $attributes->all() : $mounted->getAttributes()->all(),
            $children
        ));
        $this->stack[$id][] = $children;
    }

    public function finish(PostRenderEvent $event): void
    {
        $request = $this->requests->getMainRequest();
        if (null !== $request && null !== ($id = RequestJournal::requestId($request)) && !empty($this->stack[$id])) {
            array_pop($this->stack[$id]);
        }
    }
}
