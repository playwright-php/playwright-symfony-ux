<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Tests\Fixtures\App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TurboController
{
    #[Route('/turbo/frame', methods: ['GET'])]
    public function frame(): Response
    {
        return new Response('<html><body><turbo-frame id="message"><p>Loaded</p></turbo-frame></body></html>');
    }

    #[Route('/turbo/stream', methods: ['POST'])]
    public function stream(): Response
    {
        return new Response(
            '<turbo-stream action="append" target="messages"><template><p>Sent</p></template></turbo-stream>',
            headers: ['Content-Type' => 'text/vnd.turbo-stream.html'],
        );
    }
}
