<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Internal\Mount;

use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/** @internal */
final readonly class MountController
{
    public function __construct(private MountRegistry $registry, private Environment $twig)
    {
    }

    public function __invoke(string $id): Response
    {
        $mount = $this->registry->consume($id);
        $content = $this->twig->createTemplate($mount->source, 'ux-fixture-'.$id)->render($mount->context);

        $root = new \Twig\Markup(sprintf('<main data-ux-mount="%s">%s</main>', $id, $content), $this->twig->getCharset());

        return new Response($this->twig->render($mount->layout, [
            '__playwright_mount' => $root,
            'mount_id' => $id,
            'content' => $content,
        ]), headers: ['Cache-Control' => 'no-store']);
    }
}
