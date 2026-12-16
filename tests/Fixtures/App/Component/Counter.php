<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Fixtures\App\Component;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('Counter')]
final class Counter
{
    use DefaultActionTrait;

    #[LiveProp]
    public int $count = 0;

    #[LiveProp(writable: true)]
    public string $name = '';

    #[LiveAction]
    public function increment(): void
    {
        ++$this->count;
    }
}
