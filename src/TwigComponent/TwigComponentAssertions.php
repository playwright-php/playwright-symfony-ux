<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\TwigComponent;

use Playwright\Symfony\Ux\Testing\UxAssertions;

/** @extends UxAssertions<TwigComponentScope> */
final class TwigComponentAssertions extends UxAssertions
{
    use RenderAssertions;
}
