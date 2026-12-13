<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Fixtures\App\Component;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent('Notice', template: new \Symfony\UX\TwigComponent\Attribute\FromMethod('template'))]
final class Notice
{
    public string $text;

    #[\Symfony\UX\TwigComponent\Attribute\ExposeInTemplate('heading')]
    public function getHeading(): string
    {
        return strtoupper($this->text);
    }

    public function template(): string
    {
        return '' === $this->text ? 'components/EmptyNotice.html.twig' : 'components/Notice.html.twig';
    }

    public function mount(string $text): void
    {
        $this->text = trim($text);
    }
}
