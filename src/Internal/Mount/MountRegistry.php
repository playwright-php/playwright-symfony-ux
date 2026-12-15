<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Internal\Mount;

use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @internal */
final class MountRegistry
{
    /** @var array<string, MountDescriptor|null> */
    private array $descriptors = [];

    public function register(MountDescriptor $descriptor): string
    {
        $id = bin2hex(random_bytes(16));
        $this->descriptors[$id] = $descriptor;

        return $id;
    }

    public function consume(string $id): MountDescriptor
    {
        if (!array_key_exists($id, $this->descriptors)) {
            throw new NotFoundHttpException('Unknown UX mount.');
        }
        $descriptor = $this->descriptors[$id];
        if (null === $descriptor) {
            throw new GoneHttpException('This UX mount has already been consumed. Mount a new fixture to reload.');
        }
        $this->descriptors[$id] = null;

        return $descriptor;
    }

    public function clear(): void
    {
        $this->descriptors = [];
    }
}
